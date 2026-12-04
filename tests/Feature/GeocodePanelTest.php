<?php

namespace Tests\Feature;

use App\Enums\GeocodeStatus;
use App\Jobs\DispatchGeocodeBatchJob;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GeocodePanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_geocode_returns_accepted_and_dispatches_batch_job(): void
    {
        Queue::fake();

        $user = User::factory()->admin()->create();
        Customer::factory()->count(2)->create([
            'geocode_status' => GeocodeStatus::Pending,
            'latitude' => null,
            'longitude' => null,
        ]);

        $response = $this->actingAs($user)->postJson(route('geocode.start'));

        $response->assertAccepted()
            ->assertJsonPath('total', 2);

        Queue::assertPushed(DispatchGeocodeBatchJob::class);
    }

    public function test_status_json_includes_global_stats(): void
    {
        $user = User::factory()->admin()->create();
        Customer::factory()->located()->create(['geocode_status' => GeocodeStatus::Located]);

        $this->actingAs($user)
            ->getJson(route('geocode.status'))
            ->assertOk()
            ->assertJsonStructure(['stats' => ['total', 'located', 'pending', 'failed', 'insufficient'], 'run']);
    }
}