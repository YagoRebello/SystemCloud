<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapPointRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_point_admin_routes_return_not_found(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->delete('/map-points/1')->assertNotFound();
        $this->actingAs($user)->delete('/map-points', ['source' => 'test.kml'])->assertNotFound();
    }
}