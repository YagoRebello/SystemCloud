<?php

namespace App\Services\Finance;

use App\Enums\FinanceReserveMovementType;
use App\Enums\FinanceTransactionType;
use App\Models\FinanceAccount;
use App\Models\FinanceInvoice;
use App\Models\FinanceReimbursement;
use App\Models\FinanceReserve;
use App\Models\FinanceReserveMovement;
use App\Models\FinanceTransaction;
use App\Models\FinanceTransfer;
use App\Models\User;
use Carbon\Carbon;

class FinanceBalanceService
{
    public function accountBalance(FinanceAccount $account, ?Carbon $until = null): int
    {
        $untilDate = $until?->toDateString();
        $balance = $account->opening_balance_cents;

        $transactions = FinanceTransaction::query()
            ->where('user_id', $account->user_id)
            ->where('account_id', $account->id)
            ->when($untilDate, fn ($query) => $query->whereDate('occurred_on', '<=', $untilDate))
            ->get(['type', 'amount_cents']);

        foreach ($transactions as $transaction) {
            $balance += $this->accountDelta($transaction->type, $transaction->amount_cents);
        }

        $incoming = FinanceTransfer::query()
            ->where('user_id', $account->user_id)
            ->where('to_account_id', $account->id)
            ->when($untilDate, fn ($query) => $query->whereDate('occurred_on', '<=', $untilDate))
            ->sum('amount_cents');

        return $balance + (int) $incoming;
    }

    public function availableBalance(User $user, ?Carbon $until = null): int
    {
        return FinanceAccount::query()
            ->forUser($user)
            ->where('is_active', true)
            ->get()
            ->sum(fn (FinanceAccount $account) => $this->accountBalance($account, $until));
    }

    public function reserveBalance(FinanceReserve $reserve): int
    {
        $deposits = (int) FinanceReserveMovement::query()
            ->where('reserve_id', $reserve->id)
            ->where('type', FinanceReserveMovementType::Deposit)
            ->sum('amount_cents');
        $withdrawals = (int) FinanceReserveMovement::query()
            ->where('reserve_id', $reserve->id)
            ->where('type', FinanceReserveMovementType::Withdrawal)
            ->sum('amount_cents');

        return $deposits - $withdrawals;
    }

    public function reservedTotal(User $user): int
    {
        return FinanceReserve::query()
            ->forUser($user)
            ->where('is_active', true)
            ->get()
            ->sum(fn (FinanceReserve $reserve) => $this->reserveBalance($reserve));
    }

    public function committedInvoiceTotal(User $user): int
    {
        return (int) FinanceInvoice::query()
            ->forUser($user)
            ->where('status', '!=', 'paid')
            ->get()
            ->sum(fn (FinanceInvoice $invoice) => $invoice->pendingCents());
    }

    public function pendingReimbursementTotal(User $user): int
    {
        return FinanceReimbursement::query()
            ->forUser($user)
            ->get()
            ->sum(fn (FinanceReimbursement $item) => $item->pendingCents());
    }

    public function monthIncome(User $user, Carbon $from, Carbon $to): int
    {
        return (int) FinanceTransaction::query()
            ->forUser($user)
            ->where('type', FinanceTransactionType::Income)
            ->whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])
            ->sum('amount_cents');
    }

    public function monthExpense(User $user, Carbon $from, Carbon $to): int
    {
        return (int) FinanceTransaction::query()
            ->forUser($user)
            ->where('type', FinanceTransactionType::Expense)
            ->whereBetween('occurred_on', [$from->toDateString(), $to->toDateString()])
            ->sum('amount_cents');
    }

    private function accountDelta(FinanceTransactionType $type, int $amountCents): int
    {
        return match ($type) {
            FinanceTransactionType::Income, FinanceTransactionType::Reimbursement, FinanceTransactionType::ReserveWithdrawal => $amountCents,
            FinanceTransactionType::Expense, FinanceTransactionType::InvoicePayment, FinanceTransactionType::ReserveDeposit, FinanceTransactionType::Transfer => -$amountCents,
        };
    }
}
