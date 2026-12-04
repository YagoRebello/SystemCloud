<?php

namespace Tests\Feature;

use App\Enums\RoutePlanStatus;
use App\Models\Customer;
use App\Models\RoutePlan;
use App\Models\RouteStop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutePlanWithoutGpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_accepts_customer_without_coordinates(): void
    {
        $user = User::factory()->create();

        $withGps = Customer::factory()->create([
            'latitude' => -23.55,
            'longitude' => -46.63,
            'address' => 'Rua A, 1',
            'city' => 'São Paulo',
        ]);

        $withoutGps = Customer::factory()->create([
            'latitude' => null,
            'longitude' => null,
            'address' => 'Rua B, 2',
            'city' => 'São Paulo',
        ]);

        $this->actingAs($user)
            ->post(route('routes.store'), [
                'customer_ids' => [$withGps->id, $withoutGps->id],
                'order_mode' => 'manual',
            ])
            ->assertRedirect(route('routes.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('route_stops', [
            'customer_id' => $withoutGps->id,
        ]);
    }

    public function test_store_form_on_index_does_not_nest_geocode_forms(): void
    {
        $user = User::factory()->admin()->create();

        Customer::factory()->create([
            'latitude' => -23.55,
            'longitude' => -46.63,
            'address' => 'Rua com GPS',
            'city' => 'São Paulo',
        ]);

        Customer::factory()->create([
            'latitude' => null,
            'longitude' => null,
            'address' => 'Rua sem GPS',
            'city' => 'São Paulo',
        ]);

        $html = $this->actingAs($user)
            ->get(route('routes.index'))
            ->assertOk()
            ->assertSee('data-route-store-form', false)
            ->assertSee('Planejar rota', false)
            ->assertSee('sem GPS', false)
            ->getContent();

        $start = strpos($html, 'data-route-store-form');
        $this->assertNotFalse($start);

        $end = strpos($html, 'Planejar rota', $start);
        $this->assertNotFalse($end);

        $segment = substr($html, $start, $end - $start);
        preg_match_all('/<form\b/i', $segment, $forms);

        $this->assertCount(0, $forms[0], 'O formulário Nova rota não deve conter outro <form> aninhado.');
    }

    public function test_sequence_update_persists_stop_order(): void
    {
        $user = User::factory()->create();
        $customers = Customer::factory()->count(3)->create([
            'latitude' => -23.55,
            'longitude' => -46.63,
            'address' => 'Rua Teste',
            'city' => 'São Paulo',
        ]);

        $plan = RoutePlan::query()->create([
            'user_id' => $user->id,
            'name' => 'Rota teste',
            'status' => RoutePlanStatus::Active,
        ]);

        $stops = $customers->map(fn (Customer $customer, int $index) => RouteStop::query()->create([
            'route_plan_id' => $plan->id,
            'customer_id' => $customer->id,
            'position' => $index + 1,
            'status' => \App\Enums\VisitStatus::Pending,
        ]));

        $reordered = [$stops[2]->id, $stops[0]->id, $stops[1]->id];

        $this->actingAs($user)
            ->post(route('routes.sequence', $plan), [
                'ordered_ids' => $reordered,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, RouteStop::query()->find($stops[2]->id)?->position);
        $this->assertSame(2, RouteStop::query()->find($stops[0]->id)?->position);
        $this->assertSame(3, RouteStop::query()->find($stops[1]->id)?->position);
    }
}