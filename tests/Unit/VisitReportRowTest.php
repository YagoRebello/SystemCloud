<?php

namespace Tests\Unit;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\Visit;
use App\Support\VisitReportRow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitReportRowTest extends TestCase
{
    use RefreshDatabase;

    public function test_visit_date_without_time(): void
    {
        $customer = Customer::factory()->create();
        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => null,
            'visited_at' => Carbon::parse('2026-12-03 18:45:00', 'America/Sao_Paulo')->utc(),
            'status' => VisitStatus::Visited,
        ]);

        $this->assertSame('03/12/2026', VisitReportRow::visitDate($visit));
    }

    public function test_quem_atende_uses_seller_name_not_attended_by(): void
    {
        $customer = Customer::factory()->create([
            'seller_name' => 'Vendedor Oficial',
        ]);

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => null,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
            'attended_by' => 'Outra Pessoa',
        ]);

        $this->assertSame('Vendedor Oficial', VisitReportRow::quemAtende($customer));
    }
}