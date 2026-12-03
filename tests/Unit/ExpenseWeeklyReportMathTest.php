<?php

namespace Tests\Unit;

use App\Support\ExpenseMoneyFormat;
use App\Support\ExpenseReportDefaults;
use App\Support\ExpenseWeeklyReportMath;
use Tests\TestCase;

class ExpenseWeeklyReportMathTest extends TestCase
{
    public function test_sums_main_vehicle_and_rate_into_grand_total(): void
    {
        $grid = ExpenseReportDefaults::emptyGrid();
        $grid['main_lines'][0]['days']['mon'] = 10;
        $grid['main_lines'][0]['days']['tue'] = 20;
        $grid['vehicle_lines'][0]['days']['mon'] = 5;
        $grid['rate_by_day']['fri'] = 15;

        $totals = ExpenseWeeklyReportMath::totalsForGrid($grid);

        $this->assertSame(30.0, $totals['main_line_totals'][0]);
        $this->assertSame(5.0, $totals['vehicle_line_totals'][0]);
        $this->assertSame(15.0, $totals['rate_line_total']);
        $this->assertSame(50.0, $totals['grand_total']);
        $this->assertSame(15.0, $totals['daily_totals']['mon']);
        $this->assertSame(15.0, $totals['daily_totals']['fri']);
    }

    public function test_money_format_uses_dash_when_empty(): void
    {
        $this->assertSame('R$ -', ExpenseMoneyFormat::br(null));
        $this->assertSame('R$ 1.234,56', ExpenseMoneyFormat::br(1234.56));
    }

    public function test_money_format_total_shows_zero(): void
    {
        $this->assertSame('R$ 0,00', ExpenseMoneyFormat::brTotal(0.0));
        $this->assertSame('R$ 0,00', ExpenseMoneyFormat::brTotal(null));
    }
}