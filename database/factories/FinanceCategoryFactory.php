<?php

namespace Database\Factories;

use App\Enums\FinanceCategoryKind;
use App\Models\FinanceCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceCategory>
 */
class FinanceCategoryFactory extends Factory
{
    protected $model = FinanceCategory::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'name' => fake()->unique()->words(2, true),
            'kind' => FinanceCategoryKind::Expense,
            'is_system' => false,
        ];
    }
}
