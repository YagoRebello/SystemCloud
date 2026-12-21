<?php

namespace App\Services\Finance;

use App\Enums\FinanceInvoiceStatus;
use App\Enums\FinanceTransactionType;
use App\Models\FinanceCard;
use App\Models\FinanceInvoice;
use App\Models\FinanceTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceInvoiceService
{
    public function __construct(
        private FinanceCalendar $calendar,
        private FinanceInvoiceCycle $cycle,
    ) {}

    public function invoiceForPurchase(FinanceCard $card, Carbon $purchaseDate): FinanceInvoice
    {
        $closing = $this->cycle->closingDateForPurchase($card, $purchaseDate);
        $due = $this->cycle->dueDateForClosing($card, $closing);

        $invoice = FinanceInvoice::query()->firstOrCreate(
            [
                'card_id' => $card->id,
                'closing_date' => $closing->toDateString(),
            ],
            [
                'user_id' => $card->user_id,
                'due_date' => $due->toDateString(),
                'status' => FinanceInvoiceStatus::Open,
                'total_cents' => 0,
                'paid_cents' => 0,
            ],
        );

        return $this->refresh($invoice);
    }

    public function refresh(FinanceInvoice $invoice): FinanceInvoice
    {
        $total = (int) FinanceTransaction::query()
            ->where('invoice_id', $invoice->id)
            ->where('type', FinanceTransactionType::Expense)
            ->sum('amount_cents');

        $paid = (int) $invoice->payments()->sum('amount_cents');
        $today = $this->calendar->today();
        $closed = $today->gt($invoice->closing_date);

        $status = FinanceInvoiceStatus::Open;
        if ($paid > 0 && $paid < $total) {
            $status = FinanceInvoiceStatus::PartiallyPaid;
        } elseif ($total > 0 && $paid >= $total) {
            $status = FinanceInvoiceStatus::Paid;
        } elseif ($closed) {
            $status = FinanceInvoiceStatus::Closed;
        }

        $invoice->forceFill([
            'total_cents' => $total,
            'paid_cents' => $paid,
            'status' => $status,
        ])->save();

        return $invoice->refresh();
    }

    public function refreshCardInvoices(FinanceCard $card): void
    {
        $card->invoices()->each(fn (FinanceInvoice $invoice) => $this->refresh($invoice));
    }

    public function pay(FinanceInvoice $invoice, int $accountId, int $amountCents, string $paidOn, ?string $notes = null): void
    {
        DB::transaction(function () use ($invoice, $accountId, $amountCents, $paidOn, $notes): void {
            $invoice = FinanceInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $this->refresh($invoice);

            $pending = $invoice->pendingCents();
            if ($amountCents < 1 || $amountCents > $pending) {
                throw new \InvalidArgumentException('O valor do pagamento deve ser maior que zero e no máximo o saldo pendente.');
            }

            $invoice->loadMissing('card');

            $payment = $invoice->payments()->create([
                'user_id' => $invoice->user_id,
                'account_id' => $accountId,
                'amount_cents' => $amountCents,
                'paid_on' => $paidOn,
                'notes' => $notes,
            ]);

            FinanceTransaction::query()->create([
                'user_id' => $invoice->user_id,
                'account_id' => $accountId,
                'card_id' => $invoice->card_id,
                'invoice_id' => $invoice->id,
                'invoice_payment_id' => $payment->id,
                'type' => FinanceTransactionType::InvoicePayment,
                'description' => 'Pagamento da fatura '.$invoice->card->name,
                'amount_cents' => $amountCents,
                'occurred_on' => $paidOn,
                'notes' => $notes,
            ]);

            $this->refresh($invoice);
        });
    }
}
