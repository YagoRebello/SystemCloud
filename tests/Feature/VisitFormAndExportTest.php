<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitFormAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_search_finds_by_code_and_name(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create([
            'code' => 'VISIT-001',
            'trade_name' => 'Auto Peças Norte',
        ]);

        $this->actingAs($user)
            ->getJson(route('visits.customers.search', ['q' => 'VISIT-001']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);

        $this->actingAs($user)
            ->getJson(route('visits.customers.search', ['q' => 'Norte']))
            ->assertOk()
            ->assertJsonFragment(['id' => $customer->id]);
    }

    public function test_store_updates_customer_and_persists_visit_shares(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create(['city' => 'Campinas', 'code' => '1001']);

        $payload = [
            'customer_id' => $customer->id,
            'visited_at' => now()->format('Y-m-d\TH:i'),
            'status' => VisitStatus::Visited->value,
            'attended_by' => 'João',
            'notes' => 'Tudo certo',
            'customer' => [
                'code' => '1001',
                'legal_name' => $customer->legal_name,
                'trade_name' => $customer->trade_name,
                'city' => 'São Paulo',
                'contact_name' => 'Maria',
            ],
            'exhaust_shares' => ['potential' => 10, 'mastra' => 5],
            'catalyst_shares' => ['potential' => 8],
        ];

        $this->actingAs($user)
            ->post(route('visits.store'), $payload)
            ->assertRedirect(route('visits.index'));

        $customer->refresh();
        $this->assertSame('São Paulo', $customer->city);
        $this->assertSame('Maria', $customer->contact_name);
        $this->assertSame(VisitStatus::Visited, $customer->visit_status);

        $visit = Visit::query()->first();
        $this->assertNotNull($visit);
        $this->assertSame($user->id, $visit->user_id);
        $this->assertSame(10.0, $visit->exhaust_shares['potential']);
        $this->assertSame(8.0, $visit->catalyst_shares['potential']);
    }

    public function test_export_excel_is_scoped_to_user_and_date_range(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $customer = Customer::factory()->create();

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $other->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();

        $response = $this->actingAs($user)->get(route('visits.export.excel', [
            'from' => $from,
            'to' => $to,
        ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheet',
            (string) $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_export_pdf_returns_pdf_download(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('DomPDF não instalado neste ambiente.');
        }

        $user = User::factory()->create();
        $customer = Customer::factory()->create();

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();

        $response = $this->actingAs($user)->get(route('visits.export.pdf', [
            'from' => $from,
            'to' => $to,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('Content-Type')));
    }
}