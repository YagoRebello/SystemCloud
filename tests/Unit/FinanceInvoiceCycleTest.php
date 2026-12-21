<?php

namespace Tests\Unit;

use App\Models\FinanceCard;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceInvoiceCycle;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class FinanceInvoiceCycleTest extends TestCase
{
    public function test_purchase_on_or_before_closing_stays_on_current_invoice(): void
    {
        $cycle = new FinanceInvoiceCycle(new FinanceCalendar);
        $card = new FinanceCard(['closing_day' => 6, 'due_day' => 13]);

        $closing = $cycle->closingDateForPurchase($card, Carbon::parse('2026-12-06', 'America/Sao_Paulo'));
        $due = $cycle->dueDateForClosing($card, $closing);

        $this->assertSame('2026-12-06', $closing->toDateString());
        $this->assertSame('2026-12-13', $due->toDateString());
    }

    public function test_purchase_after_closing_goes_to_next_invoice(): void
    {
        $cycle = new FinanceInvoiceCycle(new FinanceCalendar);
        $card = new FinanceCard(['closing_day' => 6, 'due_day' => 13]);

        $closing = $cycle->closingDateForPurchase($card, Carbon::parse('2026-12-07', 'America/Sao_Paulo'));
        $due = $cycle->dueDateForClosing($card, $closing);

        $this->assertSame('2027-01-06', $closing->toDateString());
        $this->assertSame('2027-01-13', $due->toDateString());
    }

    public function test_closing_day_31_uses_last_day_of_february(): void
    {
        $cycle = new FinanceInvoiceCycle(new FinanceCalendar);
        $card = new FinanceCard(['closing_day' => 31, 'due_day' => 10]);

        $closing = $cycle->closingDateForPurchase($card, Carbon::parse('2026-02-10', 'America/Sao_Paulo'));
        $due = $cycle->dueDateForClosing($card, $closing);

        $this->assertSame('2026-02-28', $closing->toDateString());
        $this->assertSame('2026-03-10', $due->toDateString());
    }
}
