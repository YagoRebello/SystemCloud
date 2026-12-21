<?php

namespace Database\Factories;

use App\Models\FinanceSalaryPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceSalaryPlan>
 */
class FinanceSalaryPlanFactory extends Factory
{
    protected $model = FinanceSalaryPlan::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'name' => 'Salário',
            'monthly_amount_cents' => 500000,
            'is_active' => true,
        ];
    }
}
