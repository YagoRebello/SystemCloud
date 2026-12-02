<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Models\MapPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerEffectiveCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_effective_coordinates_ignores_map_points(): void
    {
        $customer = Customer::factory()->create([
            'latitude' => null,
            'longitude' => null,
        ]);

        MapPoint::query()->create([
            'customer_id' => $customer->id,
            'name' => '100',
            'latitude' => -23.5,
            'longitude' => -46.6,
            'fingerprint' => 'fp-coords-test',
            'source_filename' => 'test.kml',
            'match_confidence' => 'code',
            'match_confirmed' => true,
        ]);

        $this->assertNull($customer->effectiveCoordinates());
        $this->assertFalse($customer->hasRouteLocation());
    }

    public function test_effective_coordinates_returns_customer_record(): void
    {
        $customer = Customer::factory()->create([
            'latitude' => -23.1,
            'longitude' => -46.2,
        ]);

        $coords = $customer->effectiveCoordinates();
        $this->assertNotNull($coords);
        $this->assertSame(-23.1, $coords['latitude']);
        $this->assertSame(-46.2, $coords['longitude']);
    }
}