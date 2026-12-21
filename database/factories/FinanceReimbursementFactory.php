<?php

namespace Database\Factories;

use App\Enums\FinanceReimbursementKind;
use App\Enums\FinanceReimbursementStatus;
use App\Models\FinanceReimbursement;
use App\Models\FinanceTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceReimbursement>
 */
class FinanceReimbursementFactory extends Factory
{
    protected $model = FinanceReimbursement::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'transaction_id' => FinanceTransaction::factory(),
            'kind' => FinanceReimbursementKind::Full,
            'expense_cents' => 15000,
            'expected_cents' => 15000,
            'received_cents' => 0,
            'status' => FinanceReimbursementStatus::Pending,
        ];
    }
}
