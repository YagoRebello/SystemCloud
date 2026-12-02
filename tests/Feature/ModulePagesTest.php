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
            'imports.kml.create',
            'map.index',
            'nearby.index',
            'routes.index',
            'visits.index',
            'visits.create',
            'settings.edit',
            'map-points.index',
            'geocode.batch',
        ];

        foreach ($routes as $name) {
            $this->actingAs($user)->get(route($name))->assertOk();
        }
    }
}