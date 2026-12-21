<?php

namespace Database\Factories;

use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceTransactionType;
use App\Models\FinanceTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceTransaction>
 */
class FinanceTransactionFactory extends Factory
{
    protected $model = FinanceTransaction::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'type' => FinanceTransactionType::Expense,
            'description' => 'Lançamento teste',
            'amount_cents' => 15000,
            'occurred_on' => '2026-12-04',
            'payment_method' => FinancePaymentMethod::Pix,
        ];
    }
}
