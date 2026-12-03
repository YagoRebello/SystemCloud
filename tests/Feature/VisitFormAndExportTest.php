<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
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
            'visited_at' => '2026-12-03T15:30',
            'client_timezone' => 'America/Sao_Paulo',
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

        $expectedUtc = Carbon::parse('2026-12-03 15:30', 'America/Sao_Paulo')->utc();
        $this->assertTrue($visit->visited_at->equalTo($expectedUtc));
    }

    public function test_destroy_only_allowed_for_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $customer = Customer::factory()->create();

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $owner->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $this->actingAs($other)
            ->delete(route('visits.destroy', $visit))
            ->assertForbidden();

        $this->actingAs($owner)
            ->delete(route('visits.destroy', $visit))
            ->assertRedirect(route('visits.index'));

        $this->assertDatabaseMissing('visits', ['id' => $visit->id]);
    }

    public function test_export_ids_scoped_to_user_and_range(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $customer = Customer::factory()->create();

        $mine = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => '2026-12-03 12:00:00',
            'status' => VisitStatus::Visited,
        ]);

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $other->id,
            'visited_at' => '2026-12-03 12:00:00',
            'status' => VisitStatus::Visited,
        ]);

        $response = $this->actingAs($user)->getJson(route('visits.export.ids', [
            'from' => '2026-12-01',
            'to' => '2026-12-07',
        ]));

        $response->assertOk();
        $response->assertJson(['ids' => [$mine->id]]);
    }

    public function test_export_excel_only_selected_ids(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create();

        $first = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $second = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now()->subHour(),
            'status' => VisitStatus::Visited,
        ]);

        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();

        $this->actingAs($user)
            ->post(route('visits.export.excel'), [
                'from' => $from,
                'to' => $to,
                'visit_ids' => [$first->id],
            ])
            ->assertOk();

        $this->actingAs($user)
            ->post(route('visits.export.excel'), [
                'from' => $from,
                'to' => $to,
                'visit_ids' => [$second->id],
            ])
            ->assertOk();

        $this->actingAs($user)
            ->post(route('visits.export.excel'), [
                'from' => $from,
                'to' => $to,
                'visit_ids' => [$first->id, 999999],
            ])
            ->assertStatus(422);
    }

    public function test_export_pdf_returns_pdf_download(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('DomPDF não instalado neste ambiente.');
        }

        $user = User::factory()->create();
        $customer = Customer::factory()->create();

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();

        $response = $this->actingAs($user)->post(route('visits.export.pdf', [
            'from' => $from,
            'to' => $to,
            'visit_ids' => [$visit->id],
        ]));

        $response->assertOk();
        $this->assertStringContainsString('pdf', strtolower((string) $response->headers->get('Content-Type')));
    }

    public function test_index_filters_by_customer_code(): void
    {
        $user = User::factory()->create();
        $customerA = Customer::factory()->create([
            'code' => 'FILT-A-100',
            'trade_name' => 'Cliente Alfa',
        ]);
        $customerB = Customer::factory()->create([
            'code' => 'FILT-B-200',
            'trade_name' => 'Cliente Beta',
        ]);

        Visit::query()->create([
            'customer_id' => $customerA->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);
        Visit::query()->create([
            'customer_id' => $customerB->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $this->actingAs($user)
            ->get(route('visits.index', ['customer_code' => 'FILT-A']))
            ->assertOk()
            ->assertSee('FILT-A-100', false)
            ->assertSee('Cliente Alfa', false)
            ->assertDontSee('Cliente Beta', false);

        $this->actingAs($user)
            ->get(route('visits.index'))
            ->assertOk()
            ->assertSee('Cliente Alfa', false)
            ->assertSee('Cliente Beta', false);
    }

    public function test_index_lists_customer_code(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create([
            'code' => 'LIST-0099',
            'trade_name' => 'Loja Centro',
        ]);

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $this->actingAs($user)
            ->get(route('visits.index'))
            ->assertOk()
            ->assertSee('LIST-0099', false)
            ->assertSee('Código', false);
    }
}