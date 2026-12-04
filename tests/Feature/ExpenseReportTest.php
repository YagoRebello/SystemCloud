<?php

namespace Tests\Feature;

use App\Models\ExpenseReport;
use App\Models\User;
use App\Support\ExpenseReportDefaults;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_has_mastra_defaults(): void
    {
        $user = User::factory()->create(['name' => 'Yago Rebelo']);

        $this->actingAs($user)
            ->get(route('expenses.create'))
            ->assertOk()
            ->assertSee('Mastra', false)
            ->assertSee('Promotor de Vendas', false)
            ->assertSee('Yago Rebelo', false);
    }

    public function test_store_persists_report_and_redirects_to_edit(): void
    {
        $user = User::factory()->create();
        [$from, $to] = ExpenseReportDefaults::currentWeekMonSat();

        $payload = $this->validPayload($from, $to);

        $this->actingAs($user)
            ->post(route('expenses.store'), $payload)
            ->assertRedirect();

        $report = ExpenseReport::query()->first();
        $this->assertNotNull($report);
        $this->assertSame($user->id, $report->user_id);
        $this->assertSame('Mastra', $report->company);
        $this->assertSame(50.0, $report->grid['main_lines'][0]['days']['mon']);
    }

    public function test_other_user_can_download_pdf_but_not_edit(): void
    {
        $owner = User::factory()->create(['name' => 'Dono do RDV']);
        $intruder = User::factory()->create();
        $report = ExpenseReport::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->get(route('expenses.edit', $report))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->get(route('expenses.pdf', $report))
            ->assertOk();
    }

    public function test_index_lists_all_reports_with_creator_name(): void
    {
        $owner = User::factory()->create(['name' => 'Maria']);
        $viewer = User::factory()->create();
        $report = ExpenseReport::factory()->for($owner)->create(['collaborator' => 'RDV Maria']);

        $this->actingAs($viewer)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('RDV Maria', false)
            ->assertSee('Maria', false);
    }

    public function test_admin_can_edit_another_users_report(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = ExpenseReport::factory()->for($owner)->create();

        $this->actingAs($admin)
            ->get(route('expenses.edit', $report))
            ->assertOk();
    }

    public function test_pdf_download_returns_pdf(): void
    {
        $user = User::factory()->create();
        $report = ExpenseReport::factory()->for($user)->create();

        $response = $this->actingAs($user)->get(route('expenses.pdf', $report));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_store_accepts_arbitrary_period_range(): void
    {
        $user = User::factory()->create();
        $from = Carbon::parse('2026-12-03')->toDateString();
        $to = Carbon::parse('2026-12-07')->toDateString();

        $payload = $this->validPayload($from, $to);

        $this->actingAs($user)
            ->post(route('expenses.store'), $payload)
            ->assertRedirect();

        $report = ExpenseReport::query()->first();
        $this->assertNotNull($report);
        $this->assertSame($from, $report->period_from->toDateString());
        $this->assertSame($to, $report->period_to->toDateString());
    }

    public function test_difference_to_receive_is_persisted_without_computed_difference(): void
    {
        $user = User::factory()->create();
        [$from, $to] = ExpenseReportDefaults::currentWeekMonSat();
        $payload = $this->validPayload($from, $to);
        $payload['difference_to_receive'] = 125.5;

        $this->actingAs($user)
            ->post(route('expenses.store'), $payload)
            ->assertRedirect();

        $report = ExpenseReport::query()->first();
        $this->assertNotNull($report);
        $this->assertSame('125.50', (string) $report->difference_to_receive);
        $this->assertArrayNotHasKey('difference', $report->computed_totals ?? []);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(string $from, string $to): array
    {
        $grid = ExpenseReportDefaults::emptyGrid();
        $grid['main_lines'][0]['days']['mon'] = 50;

        return [
            'collaborator' => 'Yago Rebelo',
            'company' => ExpenseReportDefaults::COMPANY,
            'job_title' => ExpenseReportDefaults::JOB_TITLE,
            'period_from' => $from,
            'period_to' => $to,
            'initial_advance' => ExpenseReportDefaults::INITIAL_ADVANCE,
            'advance_b' => null,
            'car' => 'Sandero',
            'license_plate' => 'ABC1D23',
            'rate_per_km' => null,
            'expense_reason' => 'Visitas na cidade São Paulo.',
            'grid' => $grid,
        ];
    }
}