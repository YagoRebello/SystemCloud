<?php

namespace Database\Factories;

use App\Models\ExpenseReport;
use App\Models\User;
use App\Support\ExpenseReportDefaults;
use App\Support\ExpenseWeeklyReportMath;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseReport>
 */
class ExpenseReportFactory extends Factory
{
    protected $model = ExpenseReport::class;

    public function definition(): array
    {
        $grid = ExpenseReportDefaults::emptyGrid();
        $grid['main_lines'][0]['days']['mon'] = 50.0;
        $totals = ExpenseWeeklyReportMath::totalsForGrid($grid);

        [$from, $to] = ExpenseReportDefaults::currentWeekMonSat();

        return [
            'user_id' => User::factory(),
            'collaborator' => fake()->name(),
            'company' => ExpenseReportDefaults::COMPANY,
            'job_title' => ExpenseReportDefaults::JOB_TITLE,
            'period_from' => $from,
            'period_to' => $to,
            'initial_advance' => ExpenseReportDefaults::INITIAL_ADVANCE,
            'advance_b' => null,
            'car' => 'Sandero',
            'license_plate' => 'ABC1D23',
            'rate_per_km' => null,
            'expense_reason' => 'Visitas na cidade.',
            'grid' => $grid,
            'computed_totals' => array_merge($totals, [
                'difference' => ExpenseWeeklyReportMath::difference(
                    $totals['grand_total'],
                    ExpenseReportDefaults::INITIAL_ADVANCE,
                    null,
                ),
            ]),
        ];
    }
}