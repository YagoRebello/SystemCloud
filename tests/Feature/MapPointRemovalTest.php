<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MapPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapPointRemovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['systemcloud.kml_enabled' => true]);
    }

    public function test_user_can_delete_single_map_point_and_clear_orphan_customer_coords(): void
    {
        $user = User::factory()->create();
        $customer = Customer::factory()->create([
            'latitude' => -23.5,
            'longitude' => -46.6,
        ]);

        $point = MapPoint::query()->create([
            'customer_id' => $customer->id,
            'name' => '100',
            'latitude' => -23.5,
            'longitude' => -46.6,
            'fingerprint' => 'fp-single',
            'source_filename' => 'test.kml',
            'match_confidence' => 'code',
            'match_confirmed' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('map-points.destroy', $point))
            ->assertRedirect();

        $this->assertDatabaseMissing('map_points', ['id' => $point->id]);
        $customer->refresh();
        $this->assertNull($customer->latitude);
        $this->assertNull($customer->longitude);
    }

    public function test_user_can_delete_all_points_from_kml_source(): void
    {
        $user = User::factory()->create();

        foreach (['fp-a', 'fp-b'] as $fingerprint) {
            MapPoint::query()->create([
                'name' => $fingerprint,
                'latitude' => -23.5,
                'longitude' => -46.6,
                'fingerprint' => $fingerprint,
                'source_filename' => 'promo.kml',
                'match_confidence' => 'none',
                'match_confirmed' => false,
            ]);
        }

        MapPoint::query()->create([
            'name' => 'other',
            'latitude' => -23.1,
            'longitude' => -46.1,
            'fingerprint' => 'fp-other',
            'source_filename' => 'outro.kml',
            'match_confidence' => 'none',
            'match_confirmed' => false,
        ]);

        $this->actingAs($user)
            ->delete(route('map-points.destroy-by-source'), ['source' => 'promo.kml'])
            ->assertRedirect(route('map-points.index'));

        $this->assertEquals(1, MapPoint::query()->count());
        $this->assertTrue(MapPoint::query()->where('source_filename', 'outro.kml')->exists());
    }
}