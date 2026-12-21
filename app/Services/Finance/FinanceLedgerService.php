<?php

namespace App\Services\Finance;

use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceReimbursementKind;
use App\Enums\FinanceReimbursementStatus;
use App\Enums\FinanceReserveMovementType;
use App\Enums\FinanceTransactionType;
use App\Models\FinanceAccount;
use App\Models\FinanceCard;
use App\Models\FinanceInvoice;
use App\Models\FinanceReimbursement;
use App\Models\FinanceReserve;
use App\Models\FinanceTransaction;
use App\Models\FinanceTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class FinanceLedgerService
{
    public function __construct(
        private FinanceCalendar $calendar,
        private FinanceInvoiceService $invoices,
        private FinanceBalanceService $balances,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTransaction(User $user, array $data): FinanceTransaction
    {
        return DB::transaction(function () use ($user, $data) {
            $installments = max(1, (int) ($data['installments'] ?? 1));
            $method = FinancePaymentMethod::from($data['payment_method']);

            if ($installments > 1 && ! $method->usesCreditCard()) {
                throw new InvalidArgumentException('Parcelamento só é permitido no cartão de crédito.');
            }

            if ($installments === 1) {
                return $this->persistTransaction($user, $data, $data['amount_cents'], $data['occurred_on']);
            }

            return $this->createInstallments($user, $data, $installments);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTransaction(FinanceTransaction $transaction, array $data): FinanceTransaction
    {
        $this->assertMutable($transaction);

        return DB::transaction(function () use ($transaction, $data) {
            if ($transaction->isInstallment()) {
                $this->deleteInstallmentGroup($transaction);
                $data['installments'] = $transaction->installment_count;

                return $this->createTransaction($transaction->user, $data);
            }

            $previousInvoiceId = $transaction->invoice_id;
            $transaction->fill($this->transactionAttributes($transaction->user, $data, (int) $data['amount_cents'], $data['occurred_on']));
            $transaction->save();
            $this->syncInvoice($transaction, $previousInvoiceId);
            $this->syncReimbursement($transaction, $data);

            return $transaction->refresh();
        });
    }

    public function deleteTransaction(FinanceTransaction $transaction): void
    {
        $this->assertMutable($transaction);

        DB::transaction(function () use ($transaction): void {
            if ($transaction->isInstallment()) {
                $this->deleteInstallmentGroup($transaction);

                return;
            }

            $invoiceId = $transaction->invoice_id;
            $transaction->reimbursement()?->delete();
            $transaction->delete();

            if ($invoiceId) {
                $invoice = FinanceInvoice::query()->find($invoiceId);
                if ($invoice) {
                    $this->invoices->refresh($invoice);
                }
            }
        });
    }

    public function transfer(User $user, int $fromAccountId, int $toAccountId, int $amountCents, string $occurredOn, ?string $description = null, ?string $notes = null): FinanceTransfer
    {
        if ($fromAccountId === $toAccountId) {
            throw new InvalidArgumentException('A conta de origem e destino devem ser diferentes.');
        }

        return DB::transaction(function () use ($user, $fromAccountId, $toAccountId, $amountCents, $occurredOn, $description, $notes) {
            $transfer = FinanceTransfer::query()->create([
                'user_id' => $user->id,
                'from_account_id' => $fromAccountId,
                'to_account_id' => $toAccountId,
                'amount_cents' => $amountCents,
                'occurred_on' => $occurredOn,
                'description' => $description ?: 'Transferência entre contas',
                'notes' => $notes,
            ]);

            FinanceTransaction::query()->create([
                'user_id' => $user->id,
                'account_id' => $fromAccountId,
                'transfer_id' => $transfer->id,
                'type' => FinanceTransactionType::Transfer,
                'description' => $transfer->description,
                'amount_cents' => $amountCents,
                'occurred_on' => $occurredOn,
                'payment_method' => FinancePaymentMethod::Transfer,
                'notes' => $notes,
            ]);

            return $transfer;
        });
    }

    public function receiveReimbursement(FinanceReimbursement $reimbursement, int $accountId, int $amountCents, string $receivedOn): void
    {
        DB::transaction(function () use ($reimbursement, $accountId, $amountCents, $receivedOn): void {
            $pending = $reimbursement->pendingCents();
            if ($amountCents < 1 || $amountCents > $pending) {
                throw new InvalidArgumentException('O valor recebido deve ser maior que zero e no máximo o pendente.');
            }

            FinanceTransaction::query()->create([
                'user_id' => $reimbursement->user_id,
                'account_id' => $accountId,
                'category_id' => $reimbursement->transaction?->category_id,
                'type' => FinanceTransactionType::Reimbursement,
                'description' => 'Reembolso: '.$reimbursement->transaction?->description,
                'amount_cents' => $amountCents,
                'occurred_on' => $receivedOn,
                'payment_method' => FinancePaymentMethod::Transfer,
            ]);

            $received = $reimbursement->received_cents + $amountCents;
            $status = $received >= $reimbursement->expected_cents
                ? FinanceReimbursementStatus::Received
                : FinanceReimbursementStatus::Partial;

            $reimbursement->forceFill([
                'received_cents' => $received,
                'received_on' => $receivedOn,
                'status' => $status,
            ])->save();
        });
    }

    public function moveReserve(User $user, FinanceReserve $reserve, FinanceAccount $account, FinanceReserveMovementType $type, int $amountCents, string $occurredOn, ?string $notes = null): void
    {
        DB::transaction(function () use ($user, $reserve, $account, $type, $amountCents, $occurredOn, $notes): void {
            if ($amountCents < 1) {
                throw new InvalidArgumentException('Informe um valor maior que zero.');
            }

            if ($type === FinanceReserveMovementType::Withdrawal && $this->balances->reserveBalance($reserve) < $amountCents) {
                throw new InvalidArgumentException('A reserva não tem saldo suficiente.');
            }

            $reserve->movements()->create([
                'user_id' => $user->id,
                'account_id' => $account->id,
                'type' => $type,
                'amount_cents' => $amountCents,
                'occurred_on' => $occurredOn,
                'notes' => $notes,
            ]);

            FinanceTransaction::query()->create([
                'user_id' => $user->id,
                'account_id' => $account->id,
                'type' => $type === FinanceReserveMovementType::Deposit
                    ? FinanceTransactionType::ReserveDeposit
                    : FinanceTransactionType::ReserveWithdrawal,
                'description' => ($type === FinanceReserveMovementType::Deposit ? 'Depósito em ' : 'Retirada de ').$reserve->name,
                'amount_cents' => $amountCents,
                'occurred_on' => $occurredOn,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createInstallments(User $user, array $data, int $installments): FinanceTransaction
    {
        $group = (string) Str::uuid();
        $total = (int) $data['amount_cents'];
        $base = intdiv($total, $installments);
        $remainder = $total - ($base * $installments);
        $first = null;
        $start = $this->calendar->date($data['occurred_on']);

        for ($i = 1; $i <= $installments; $i++) {
            $amount = $base + ($i === $installments ? $remainder : 0);
            $date = $start->copy()->addMonthsNoOverflow($i - 1)->toDateString();
            $payload = $data;
            $payload['description'] = $data['description'].' ('.$i.'/'.$installments.')';
            $payload['installment_group'] = $group;
            $payload['installment_number'] = $i;
            $payload['installment_count'] = $installments;
            $transaction = $this->persistTransaction($user, $payload, $amount, $date);
            $first ??= $transaction;
        }

        return $first;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistTransaction(User $user, array $data, int $amountCents, string $occurredOn): FinanceTransaction
    {
        $transaction = FinanceTransaction::query()->create(
            $this->transactionAttributes($user, $data, $amountCents, $occurredOn)
        );
        $this->syncInvoice($transaction);
        $this->syncReimbursement($transaction, $data);

        return $transaction->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function transactionAttributes(User $user, array $data, int $amountCents, string $occurredOn): array
    {
        $method = isset($data['payment_method']) ? FinancePaymentMethod::from($data['payment_method']) : null;
        $cardId = $method?->usesCreditCard() ? ($data['card_id'] ?? null) : null;
        $accountId = $method?->usesCreditCard() ? null : ($data['account_id'] ?? null);

        return [
            'user_id' => $user->id,
            'category_id' => $data['category_id'] ?? null,
            'account_id' => $accountId,
            'card_id' => $cardId,
            'type' => $data['type'],
            'description' => $data['description'],
            'amount_cents' => $amountCents,
            'occurred_on' => $occurredOn,
            'payment_method' => $data['payment_method'] ?? null,
            'income_source' => $data['income_source'] ?? null,
            'notes' => $data['notes'] ?? null,
            'installment_group' => $data['installment_group'] ?? null,
            'installment_number' => $data['installment_number'] ?? null,
            'installment_count' => $data['installment_count'] ?? null,
            'recurrence_id' => $data['recurrence_id'] ?? null,
            'salary_plan_id' => $data['salary_plan_id'] ?? null,
            'salary_part_id' => $data['salary_part_id'] ?? null,
            'period_year' => $data['period_year'] ?? null,
            'period_month' => $data['period_month'] ?? null,
        ];
    }

    private function syncInvoice(FinanceTransaction $transaction, ?int $previousInvoiceId = null): void
    {
        $method = $transaction->payment_method;
        if ($transaction->type === FinanceTransactionType::Expense && $method?->usesCreditCard() && $transaction->card_id) {
            $card = FinanceCard::query()->findOrFail($transaction->card_id);
            $invoice = $this->invoices->invoiceForPurchase($card, $transaction->occurred_on);
            $transaction->forceFill(['invoice_id' => $invoice->id])->save();
            $this->invoices->refresh($invoice);
        } elseif ($transaction->invoice_id) {
            $transaction->forceFill(['invoice_id' => null])->save();
        }

        if ($previousInvoiceId && $previousInvoiceId !== $transaction->invoice_id) {
            $previous = FinanceInvoice::query()->find($previousInvoiceId);
            if ($previous) {
                $this->invoices->refresh($previous);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncReimbursement(FinanceTransaction $transaction, array $data): void
    {
        if ($transaction->type !== FinanceTransactionType::Expense) {
            return;
        }

        $kind = FinanceReimbursementKind::tryFrom((string) ($data['reimbursement_kind'] ?? 'none')) ?? FinanceReimbursementKind::None;
        if ($kind === FinanceReimbursementKind::None) {
            $transaction->reimbursement()?->delete();

            return;
        }

        $expected = $kind === FinanceReimbursementKind::Full
            ? $transaction->amount_cents
            : (int) ($data['reimbursement_expected_cents'] ?? 0);

        $transaction->reimbursement()->updateOrCreate(
            ['transaction_id' => $transaction->id],
            [
                'user_id' => $transaction->user_id,
                'kind' => $kind,
                'expense_cents' => $transaction->amount_cents,
                'expected_cents' => $expected,
                'expected_on' => $data['reimbursement_expected_on'] ?? null,
                'notes' => $data['reimbursement_notes'] ?? null,
                'status' => FinanceReimbursementStatus::Pending,
            ],
        );
    }

    private function deleteInstallmentGroup(FinanceTransaction $transaction): void
    {
        $items = FinanceTransaction::query()
            ->where('user_id', $transaction->user_id)
            ->where('installment_group', $transaction->installment_group)
            ->get();

        $invoiceIds = $items->pluck('invoice_id')->filter()->unique();
        foreach ($items as $item) {
            $this->assertMutable($item);
            $item->reimbursement()?->delete();
            $item->delete();
        }

        foreach ($invoiceIds as $invoiceId) {
            $invoice = FinanceInvoice::query()->find($invoiceId);
            if ($invoice) {
                $this->invoices->refresh($invoice);
            }
        }
    }

    private function assertMutable(FinanceTransaction $transaction): void
    {
        if (in_array($transaction->type, [
            FinanceTransactionType::InvoicePayment,
            FinanceTransactionType::Transfer,
            FinanceTransactionType::ReserveDeposit,
            FinanceTransactionType::ReserveWithdrawal,
            FinanceTransactionType::Reimbursement,
        ], true)) {
            throw new InvalidArgumentException('Este lançamento é gerado pelo sistema e não pode ser alterado por aqui.');
        }

        if ($transaction->invoice && in_array($transaction->invoice->status->value, ['paid', 'partially_paid'], true)) {
            throw new InvalidArgumentException('Não é possível alterar uma compra de fatura já paga ou parcialmente paga.');
        }
    }
}
