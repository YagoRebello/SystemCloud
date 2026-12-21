<?php

namespace Database\Factories;

use App\Models\FinanceAccount;
use App\Models\FinanceTransfer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceTransfer>
 */
class FinanceTransferFactory extends Factory
{
    protected $model = FinanceTransfer::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'from_account_id' => FinanceAccount::factory(),
            'to_account_id' => FinanceAccount::factory(),
            'amount_cents' => 10000,
            'occurred_on' => '2026-12-04',
            'description' => 'Transferência',
        ];
    }
}
