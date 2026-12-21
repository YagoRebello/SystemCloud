<?php

namespace Database\Factories;

use App\Models\FinanceReserve;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceReserve>
 */
class FinanceReserveFactory extends Factory
{
    protected $model = FinanceReserve::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'name' => 'Reserva de emergência',
            'purpose' => 'Emergência',
            'target_cents' => 1000000,
            'is_active' => true,
        ];
    }
}
