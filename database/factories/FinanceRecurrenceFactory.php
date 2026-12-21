<?php

namespace Database\Factories;

use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceRecurrenceFrequency;
use App\Enums\FinanceRecurrenceKind;
use App\Models\FinanceRecurrence;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceRecurrence>
 */
class FinanceRecurrenceFactory extends Factory
{
    protected $model = FinanceRecurrence::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'kind' => FinanceRecurrenceKind::Expense,
            'name' => 'Internet',
            'amount_cents' => 12000,
            'due_day' => 10,
            'frequency' => FinanceRecurrenceFrequency::Monthly,
            'payment_method' => FinancePaymentMethod::Pix,
            'starts_on' => '2026-01-01',
            'is_active' => true,
        ];
    }
}
