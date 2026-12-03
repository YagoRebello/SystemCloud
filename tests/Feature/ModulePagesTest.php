<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModulePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_core_pages(): void
    {
        $user = User::factory()->create();

        $routes = [
            'dashboard',
            'customers.index',
            'customers.create',
            'imports.excel.create',
            'map.index',
            'nearby.index',
            'routes.index',
            'visits.index',
            'visits.create',
            'expenses.index',
            'expenses.create',
            'settings.edit',
            'geocode.batch',
            'geocode.status',
        ];

        foreach ($routes as $name) {
            $this->actingAs($user)->get(route($name))->assertOk();
        }
    }

    public function test_kml_and_map_point_routes_are_not_public(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/imports/kml')->assertNotFound();
        $this->actingAs($user)->get('/map-points')->assertNotFound();
    }
}