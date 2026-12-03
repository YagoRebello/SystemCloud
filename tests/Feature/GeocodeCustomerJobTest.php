<?php

namespace Tests\Feature;

use App\Enums\GeocodeStatus;
use App\Jobs\GeocodeCustomerJob;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocodeCustomerJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_geocodes_customer_via_nominatim_fake(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'lat' => '-23.5505200',
                    'lon' => '-46.6333080',
                    'display_name' => 'São Paulo',
                ],
            ], 200),
        ]);

        $customer = Customer::factory()->create([
            'address' => 'Av Paulista',
            'number' => '100',
            'city' => 'São Paulo',
            'state' => 'SP',
            'geocode_status' => GeocodeStatus::Pending,
        ]);

        $job = new GeocodeCustomerJob($customer->id);
        $job->handle(app(\App\Services\CustomerGeocodeService::class));

        $customer->refresh();

        $this->assertSame(GeocodeStatus::Located, $customer->geocode_status);
        $this->assertNotNull($customer->latitude);
    }

    public function test_insufficient_address_marks_status_without_http(): void
    {
        Http::fake();

        $customer = Customer::factory()->create([
            'address' => null,
            'zip_code' => null,
            'city' => null,
            'neighborhood' => null,
            'geocode_status' => GeocodeStatus::Pending,
        ]);

        $job = new GeocodeCustomerJob($customer->id);
        $job->handle(app(\App\Services\CustomerGeocodeService::class));

        $customer->refresh();

        Http::assertNothingSent();
        $this->assertSame(GeocodeStatus::Insufficient, $customer->geocode_status);
    }
}