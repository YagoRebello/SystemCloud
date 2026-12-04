<?php

namespace Tests\Feature;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_real_counts(): void
    {
        $user = User::factory()->admin()->create();
        Customer::factory()->count(2)->create(['visit_status' => VisitStatus::Pending]);
        Customer::factory()->located()->create(['visit_status' => VisitStatus::Visited]);

        Visit::query()->create([
            'customer_id' => Customer::query()->first()->id,
            'user_id' => $user->id,
            'visited_at' => now(),
            'status' => VisitStatus::Visited,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('totalCustomers', 3)
            ->assertViewHas('withLocation', 1)
            ->assertViewHas('visitsToday', 1);
    }
}