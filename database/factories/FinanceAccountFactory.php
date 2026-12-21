<?php

namespace Database\Factories;

use App\Enums\FinanceAccountType;
use App\Models\FinanceAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceAccount>
 */
class FinanceAccountFactory extends Factory
{
    protected $model = FinanceAccount::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'name' => 'Conta principal',
            'institution' => 'Banco Teste',
            'type' => FinanceAccountType::Checking,
            'opening_balance_cents' => 100000,
            'opening_balance_on' => '2026-01-01',
            'is_active' => true,
        ];
    }
}
