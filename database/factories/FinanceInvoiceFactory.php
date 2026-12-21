<?php

namespace Database\Factories;

use App\Enums\FinanceInvoiceStatus;
use App\Models\FinanceCard;
use App\Models\FinanceInvoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceInvoice>
 */
class FinanceInvoiceFactory extends Factory
{
    protected $model = FinanceInvoice::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'card_id' => FinanceCard::factory(),
            'closing_date' => '2026-12-06',
            'due_date' => '2026-12-13',
            'status' => FinanceInvoiceStatus::Open,
            'total_cents' => 0,
            'paid_cents' => 0,
        ];
    }
}
