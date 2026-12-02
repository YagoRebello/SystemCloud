<?php

namespace Tests\Feature;

use App\Models\Customer;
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
}