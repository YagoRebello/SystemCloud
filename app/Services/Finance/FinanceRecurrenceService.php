<?php

namespace App\Services\Finance;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceRecurrenceKind;
use App\Enums\FinanceTransactionType;
use App\Models\FinanceRecurrence;
use App\Models\FinanceSalaryPlan;
use App\Models\FinanceTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;

class FinanceRecurrenceService
{
    public function __construct(
        private FinanceCalendar $calendar,
        private FinanceLedgerService $ledger,
    ) {}

    public function generateForMonth(User $user, int $year, int $month): void
    {
        [$from, $to] = $this->calendar->monthBounds($year, $month);

        FinanceRecurrence::query()
            ->forUser($user)
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', $to->toDateString())
            ->where(function ($query) use ($from): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $from->toDateString());
            })
            ->get()
            ->each(fn (FinanceRecurrence $recurrence) => $this->generateRecurrence($recurrence, $year, $month));

        FinanceSalaryPlan::query()
            ->forUser($user)
            ->where('is_active', true)
            ->with('parts')
            ->get()
            ->each(fn (FinanceSalaryPlan $plan) => $this->generateSalary($plan, $year, $month));
    }

    private function generateRecurrence(FinanceRecurrence $recurrence, int $year, int $month): void
    {
        $exists = FinanceTransaction::query()
            ->where('user_id', $recurrence->user_id)
            ->where('recurrence_id', $recurrence->id)
            ->where('period_year', $year)
            ->where('period_month', $month)
            ->exists();

        if ($exists) {
            return;
        }

        $occurredOn = $this->calendar->clampDay(
            Carbon::create($year, $month, 1, 0, 0, 0, FinanceCalendar::TIMEZONE),
            $recurrence->due_day,
        )->toDateString();

        try {
            $this->ledger->createTransaction($recurrence->user, [
                'type' => $recurrence->kind === FinanceRecurrenceKind::Income
                    ? FinanceTransactionType::Income->value
                    : FinanceTransactionType::Expense->value,
                'description' => $recurrence->name,
                'amount_cents' => $recurrence->amount_cents,
                'occurred_on' => $occurredOn,
                'payment_method' => $recurrence->payment_method->value,
                'category_id' => $recurrence->category_id,
                'account_id' => $recurrence->account_id,
                'card_id' => $recurrence->card_id,
                'income_source' => $recurrence->income_source?->value,
                'recurrence_id' => $recurrence->id,
                'period_year' => $year,
                'period_month' => $month,
            ]);
        } catch (QueryException) {
            // Unique period constraint already recorded this recurrence.
        }
    }

    private function generateSalary(FinanceSalaryPlan $plan, int $year, int $month): void
    {
        $fixed = (int) $plan->parts->where('is_remainder', false)->sum('amount_cents');
        $remainder = max(0, $plan->monthly_amount_cents - $fixed);

        foreach ($plan->parts as $part) {
            $exists = FinanceTransaction::query()
                ->where('user_id', $plan->user_id)
                ->where('salary_part_id', $part->id)
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->exists();

            if ($exists) {
                continue;
            }

            $amount = $part->is_remainder ? $remainder : (int) $part->amount_cents;
            if ($amount < 1) {
                continue;
            }

            $occurredOn = $this->calendar->clampDay(
                Carbon::create($year, $month, 1, 0, 0, 0, FinanceCalendar::TIMEZONE),
                $part->day,
            )->toDateString();

            try {
                $this->ledger->createTransaction($plan->user, [
                    'type' => FinanceTransactionType::Income->value,
                    'description' => $part->label ?: ($part->is_remainder ? $plan->name : 'Adiantamento de '.$plan->name),
                    'amount_cents' => $amount,
                    'occurred_on' => $occurredOn,
                    'payment_method' => FinancePaymentMethod::Transfer->value,
                    'category_id' => $plan->category_id,
                    'account_id' => $plan->account_id,
                    'income_source' => $part->is_remainder
                        ? FinanceIncomeSource::Salary->value
                        : FinanceIncomeSource::SalaryAdvance->value,
                    'salary_plan_id' => $plan->id,
                    'salary_part_id' => $part->id,
                    'period_year' => $year,
                    'period_month' => $month,
                ]);
            } catch (QueryException) {
                // Unique period constraint already recorded this salary part.
            }
        }
    }
}
