<?php

namespace Database\Factories;

use App\Models\FinanceCard;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceCard>
 */
class FinanceCardFactory extends Factory
{
    protected $model = FinanceCard::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'payment_account_id' => null,
            'name' => 'Cartão principal',
            'institution' => 'Banco Teste',
            'limit_cents' => 500000,
            'closing_day' => 6,
            'due_day' => 13,
            'is_active' => true,
        ];
    }
}
