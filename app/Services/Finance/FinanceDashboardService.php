<?php

namespace App\Services\Finance;

use App\Enums\FinanceInvoiceStatus;
use App\Models\FinanceCard;
use App\Models\FinanceGoal;
use App\Models\FinanceInvoice;
use App\Models\FinanceRecurrence;
use App\Models\FinanceReimbursement;
use App\Models\FinanceReserveMovement;
use App\Models\User;
use App\Support\FinanceMoney;

class FinanceDashboardService
{
    public function __construct(
        private FinanceCalendar $calendar,
        private FinanceBalanceService $balances,
        private FinanceRecurrenceService $recurrences,
        private FinanceBootstrapService $bootstrap,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(User $user, int $year, int $month): array
    {
        $this->bootstrap->ensureFor($user);
        $this->recurrences->generateForMonth($user, $year, $month);

        [$from, $to] = $this->calendar->monthBounds($year, $month);
        $income = $this->balances->monthIncome($user, $from, $to);
        $expense = $this->balances->monthExpense($user, $from, $to);
        $goal = FinanceGoal::query()->forUser($user)->where('is_active', true)->first();
        $savedThisMonth = $this->savedInMonth($user, $from->toDateString(), $to->toDateString());
        $target = $goal?->monthly_target_cents ?? 100000;

        $nextInvoice = FinanceInvoice::query()
            ->forUser($user)
            ->with('card')
            ->where('status', '!=', FinanceInvoiceStatus::Paid)
            ->orderBy('due_date')
            ->first();

        $upcoming = FinanceRecurrence::query()
            ->forUser($user)
            ->where('is_active', true)
            ->where('kind', 'expense')
            ->orderBy('due_day')
            ->limit(6)
            ->get();

        $history = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = $from->copy()->subMonthsNoOverflow($i);
            [$hFrom, $hTo] = $this->calendar->monthBounds((int) $cursor->year, (int) $cursor->month);
            $history[] = [
                'label' => $cursor->format('m/Y'),
                'income' => $this->balances->monthIncome($user, $hFrom, $hTo),
                'expense' => $this->balances->monthExpense($user, $hFrom, $hTo),
                'balance' => $this->balances->availableBalance($user, $hTo),
            ];
        }

        return [
            'year' => $year,
            'month' => $month,
            'available' => $this->balances->availableBalance($user),
            'income' => $income,
            'expense' => $expense,
            'committed' => $this->balances->committedInvoiceTotal($user),
            'creditLimit' => (int) FinanceCard::query()->forUser($user)->where('is_active', true)->sum('limit_cents'),
            'nextInvoice' => $nextInvoice,
            'upcoming' => $upcoming,
            'pendingReimbursements' => $this->balances->pendingReimbursementTotal($user),
            'reserved' => $this->balances->reservedTotal($user),
            'goalTarget' => $target,
            'goalSaved' => $savedThisMonth,
            'goalPercent' => $target > 0 ? min(100, (int) round(($savedThisMonth / $target) * 100)) : 0,
            'history' => $history,
            'pendingReimbursementItems' => FinanceReimbursement::query()
                ->forUser($user)
                ->with('transaction')
                ->where('status', '!=', 'received')
                ->latest('id')
                ->limit(5)
                ->get(),
            'money' => FinanceMoney::class,
        ];
    }

    private function savedInMonth(User $user, string $from, string $to): int
    {
        $deposits = (int) FinanceReserveMovement::query()
            ->where('user_id', $user->id)
            ->where('type', 'deposit')
            ->whereBetween('occurred_on', [$from, $to])
            ->sum('amount_cents');
        $withdrawals = (int) FinanceReserveMovement::query()
            ->where('user_id', $user->id)
            ->where('type', 'withdrawal')
            ->whereBetween('occurred_on', [$from, $to])
            ->sum('amount_cents');

        return max(0, $deposits - $withdrawals);
    }
}
