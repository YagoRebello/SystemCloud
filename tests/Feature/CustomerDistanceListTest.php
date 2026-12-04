<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDistanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_index_sorts_by_distance_within_radius(): void
    {
        $user = User::factory()->admin()->create();

        $near = Customer::factory()->create([
            'latitude' => -23.5505,
            'longitude' => -46.6333,
            'trade_name' => 'Perto',
        ]);

        Customer::factory()->create([
            'latitude' => -23.7,
            'longitude' => -46.7,
            'trade_name' => 'Longe',
        ]);

        $response = $this->actingAs($user)->get(route('customers.index', [
            'lat' => -23.55,
            'lng' => -46.63,
            'sort' => 'distance',
            'radius' => 5,
        ]));

        $response->assertOk();
        $response->assertSee('Perto');
        $response->assertDontSee('Longe');
        $response->assertSee($near->code, false);
    }
}