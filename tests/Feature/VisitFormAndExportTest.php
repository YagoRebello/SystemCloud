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

    public function test_admin_can_open_visit_create_form(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->get(route('visits.create'))
            ->assertOk();
    }

    public function test_member_cannot_open_visit_create_form(): void
    {
        $member = User::factory()->create(['role' => \App\Enums\UserRole::Member]);

        $this->actingAs($member)
            ->get(route('visits.create'))
            ->assertForbidden();
    }

    public function test_admin_can_open_visit_show_and_edit(): void
    {
        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $this->actingAs($user)
            ->get(route('visits.show', $visit))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('visits.edit', $visit))
            ->assertOk();
    }

    public function test_customer_search_finds_by_code_and_name(): void
    {
        $user = User::factory()->admin()->create();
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
        $user = User::factory()->admin()->create();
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
        $owner = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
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

    public function test_export_ids_include_all_visits_in_range(): void
    {
        $user = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $mine = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => '2026-12-03 12:00:00',
            'status' => VisitStatus::Visited,
        ]);

        $theirs = Visit::query()->create([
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
        $response->assertJson(['ids' => [$mine->id, $theirs->id]]);
    }

    public function test_member_can_export_another_users_visit(): void
    {
        $member = User::factory()->create(['role' => \App\Enums\UserRole::Member]);
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $admin->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();

        $this->actingAs($member)
            ->post(route('visits.export.excel'), [
                'from' => $from,
                'to' => $to,
                'visit_ids' => [$visit->id],
            ])
            ->assertOk();

        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('DomPDF não instalado neste ambiente.');
        }

        $this->actingAs($member)
            ->post(route('visits.export.pdf'), [
                'from' => $from,
                'to' => $to,
                'visit_ids' => [$visit->id],
            ])
            ->assertOk();
    }

    public function test_export_excel_matches_template_layout(): void
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $this->markTestSkipped('PhpSpreadsheet não instalado neste ambiente.');
        }

        $templatePath = storage_path('app/templates/MODELO_RELATORIO_VISITAS.xlsx');
        $this->assertFileExists($templatePath);

        $user = User::factory()->admin()->create(['name' => 'Promotor Teste']);
        $customer = Customer::factory()->create([
            'code' => '007193',
            'trade_name' => 'Nome Muito Longo Para Cortar No Excel',
            'city' => 'Campinas',
            'contact_name' => 'Contato Silva',
            'seller_name' => 'Vendedor ABC',
        ]);

        $longNotes = str_repeat('Observação longa para quebra de linha. ', 12);

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => Carbon::parse('2026-12-07 10:00:00', 'America/Sao_Paulo')->utc(),
            'status' => VisitStatus::Visited,
            'notes' => $longNotes,
            'exhaust_shares' => [
                'potential' => 10,
                'mastra' => 40.6,
                'tuper' => null,
            ],
            'catalyst_shares' => ['potential' => 5, 'scapex' => 100],
        ]);

        $from = '2026-12-01';
        $to = '2026-12-14';

        $response = $this->actingAs($user)->post(route('visits.export.excel'), [
            'from' => $from,
            'to' => $to,
            'visit_ids' => [$visit->id],
        ]);

        $response->assertOk();
        $temp = tempnam(sys_get_temp_dir(), 'visit-xlsx-').'.xlsx';
        file_put_contents($temp, $response->getContent());

        $templateSheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($templatePath)->getActiveSheet();
        $exportSheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($temp)->getActiveSheet();

        $this->assertEqualsCanonicalizing(
            array_keys($templateSheet->getMergeCells()),
            array_keys($exportSheet->getMergeCells()),
        );

        $this->assertSame('Promotor Teste', $exportSheet->getCell('B2')->getValue());
        $this->assertStringContainsString('01/12/2026', (string) $exportSheet->getCell('E2')->getValue());
        $this->assertStringContainsString('14/12/2026', (string) $exportSheet->getCell('E2')->getValue());

        $this->assertSame(1, $exportSheet->getCell('A6')->getValue());
        $this->assertIsNumeric($exportSheet->getCell('B6')->getValue());
        $this->assertSame(7193, $exportSheet->getCell('C6')->getValue());
        $this->assertSame(mb_substr($customer->displayName(), 0, 20), $exportSheet->getCell('D6')->getValue());
        $this->assertSame($longNotes, $exportSheet->getCell('V6')->getValue());
        $this->assertSame(10, $exportSheet->getCell('I6')->getValue());
        $this->assertSame(41, $exportSheet->getCell('J6')->getValue());
        $this->assertNull($exportSheet->getCell('K6')->getValue());
        $this->assertSame(100, $exportSheet->getCell('T6')->getValue());

        $this->assertGreaterThanOrEqual(15, $exportSheet->getRowDimension(6)->getRowHeight());

        @unlink($temp);
    }

    public function test_export_excel_supports_many_visits(): void
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $this->markTestSkipped('PhpSpreadsheet não instalado neste ambiente.');
        }

        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $ids = [];
        for ($i = 0; $i < 100; $i++) {
            $ids[] = Visit::query()->create([
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'visited_at' => now()->subDays($i),
                'status' => VisitStatus::Visited,
            ])->id;
        }

        $response = $this->actingAs($user)->post(route('visits.export.excel'), [
            'from' => now()->subDays(120)->toDateString(),
            'to' => now()->toDateString(),
            'visit_ids' => $ids,
        ]);

        $response->assertOk();
        $temp = tempnam(sys_get_temp_dir(), 'visit-xlsx-bulk-').'.xlsx';
        file_put_contents($temp, $response->getContent());

        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($temp)->getActiveSheet();
        $this->assertSame(105, $sheet->getHighestRow());

        @unlink($temp);
    }

    public function test_export_excel_allows_selected_visit_outside_declared_date_range(): void
    {
        if (! class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $this->markTestSkipped('PhpSpreadsheet não instalado neste ambiente.');
        }

        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create();

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now()->subMonths(2),
            'status' => VisitStatus::Visited,
        ]);

        $this->actingAs($user)
            ->post(route('visits.export.excel'), [
                'from' => now()->subDay()->toDateString(),
                'to' => now()->addDay()->toDateString(),
                'visit_ids' => [$visit->id],
            ])
            ->assertOk();
    }

    public function test_export_excel_only_selected_ids(): void
    {
        $user = User::factory()->admin()->create();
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

        $user = User::factory()->admin()->create();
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
        $user = User::factory()->admin()->create();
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

    public function test_update_redirects_to_list_page_containing_visit(): void
    {
        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create([
            'code' => 'PAGE-VISIT',
            'legal_name' => 'Empresa Paginação',
            'trade_name' => 'Empresa Paginação',
        ]);

        for ($i = 0; $i < 24; $i++) {
            Visit::query()->create([
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'visited_at' => now()->subMinutes($i + 1),
                'status' => VisitStatus::Visited,
            ]);
        }

        $oldest = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now()->subYear(),
            'status' => VisitStatus::Visited,
            'notes' => 'Visita antiga marcador',
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'visited_at' => '2025-01-10T09:00',
            'client_timezone' => 'America/Sao_Paulo',
            'status' => VisitStatus::Visited->value,
            'notes' => 'Visita antiga marcador',
            'customer' => [
                'code' => 'PAGE-VISIT',
                'legal_name' => $customer->legal_name,
                'trade_name' => $customer->trade_name,
            ],
            'list' => ['page' => '1'],
        ];

        $response = $this->actingAs($user)
            ->patch(route('visits.update', $oldest), $payload)
            ->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('page=2', $location);
        $this->assertStringContainsString('highlight='.$oldest->id, $location);

        $this->actingAs($user)
            ->get($location)
            ->assertOk()
            ->assertSee('Visita antiga marcador', false);
    }

    public function test_update_defaults_timezone_to_sao_paulo_when_missing(): void
    {
        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['code' => 'TZ-001', 'legal_name' => 'TZ Co', 'trade_name' => 'TZ Co']);

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'visited_at' => '2026-06-15T14:00',
            'status' => VisitStatus::Visited->value,
            'customer' => [
                'code' => 'TZ-001',
                'legal_name' => $customer->legal_name,
                'trade_name' => $customer->trade_name,
            ],
        ];

        $this->actingAs($user)
            ->patch(route('visits.update', $visit), $payload)
            ->assertRedirect();

        $expected = Carbon::parse('2026-06-15 14:00', 'America/Sao_Paulo')->utc();
        $visit->refresh();
        $this->assertTrue($visit->visited_at->equalTo($expected));
    }

    public function test_index_filters_visit_date_in_sao_paulo_timezone(): void
    {
        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create([
            'code' => 'NOITE-SP',
            'trade_name' => 'Cliente Noite SP',
        ]);

        $visitedAt = Carbon::parse('2026-06-15 23:30', 'America/Sao_Paulo')->utc();

        Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => $visitedAt,
            'status' => VisitStatus::Visited,
        ]);

        $this->actingAs($user)
            ->get(route('visits.index', ['from' => '2026-06-15', 'to' => '2026-06-15']))
            ->assertOk()
            ->assertSee('Cliente Noite SP', false);

        $this->actingAs($user)
            ->get(route('visits.index', ['from' => '2026-06-16', 'to' => '2026-06-16']))
            ->assertOk()
            ->assertDontSee('Cliente Noite SP', false);
    }

    public function test_index_lists_customer_code(): void
    {
        $user = User::factory()->admin()->create();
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

    public function test_update_clears_status_filter_when_status_changes(): void
    {
        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create([
            'code' => 'STATUS-FLTR',
            'legal_name' => 'Status Filter Co',
            'trade_name' => 'Status Filter Co',
        ]);

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
            'notes' => 'Mudou para não visitado',
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'visited_at' => '2026-06-15T10:00',
            'client_timezone' => 'America/Sao_Paulo',
            'status' => VisitStatus::NotVisited->value,
            'skip_reason' => 'Cliente ausente',
            'notes' => 'Mudou para não visitado',
            'customer' => [
                'code' => 'STATUS-FLTR',
                'legal_name' => $customer->legal_name,
                'trade_name' => $customer->trade_name,
            ],
            'list' => [
                'status' => VisitStatus::Visited->value,
                'page' => '1',
            ],
        ];

        $response = $this->actingAs($user)
            ->patch(route('visits.update', $visit), $payload)
            ->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringNotContainsString('status=', $location);
        $this->assertStringContainsString('highlight='.$visit->id, $location);

        $this->actingAs($user)
            ->get($location)
            ->assertOk()
            ->assertSee('Mudou para não visitado', false);
    }

    public function test_update_keeps_visited_at_when_resubmitted_as_utc_string(): void
    {
        $user = User::factory()->admin()->create();
        $customer = Customer::factory()->create([
            'code' => 'UTC-RT',
            'legal_name' => 'UTC Round Trip',
            'trade_name' => 'UTC Round Trip',
        ]);

        $expectedUtc = Carbon::parse('2026-08-20 15:30:00', 'UTC');

        $visit = Visit::query()->create([
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'visited_at' => $expectedUtc,
            'status' => VisitStatus::Visited,
        ]);

        $payload = [
            'customer_id' => $customer->id,
            'visited_at' => $expectedUtc->format('Y-m-d H:i:s'),
            'status' => VisitStatus::Visited->value,
            'customer' => [
                'code' => 'UTC-RT',
                'legal_name' => $customer->legal_name,
                'trade_name' => $customer->trade_name,
            ],
        ];

        $this->actingAs($user)
            ->patch(route('visits.update', $visit), $payload)
            ->assertRedirect();

        $visit->refresh();
        $this->assertTrue($visit->visited_at->equalTo($expectedUtc));
    }
}