<?php

namespace Database\Factories;

use App\Models\FinanceGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceGoal>
 */
class FinanceGoalFactory extends Factory
{
    protected $model = FinanceGoal::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'name' => 'Meta mensal',
            'monthly_target_cents' => 100000,
            'is_active' => true,
        ];
    }
}
