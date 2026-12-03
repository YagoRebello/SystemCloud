<?php

namespace Tests\Unit;

use App\Enums\GeocodeStatus;
use App\Jobs\GeocodeCustomerJob;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomerAddressGeocodeHashTest extends TestCase
{
    use RefreshDatabase;

    public function test_address_change_marks_pending_and_dispatches_geocode_job(): void
    {
        Queue::fake();

        $customer = Customer::factory()->create([
            'address' => 'Rua A',
            'city' => 'São Paulo',
            'state' => 'SP',
            'latitude' => -23.55,
            'longitude' => -46.63,
            'geocode_status' => GeocodeStatus::Located,
        ]);

        $customer->update(['address' => 'Rua B']);

        $customer->refresh();

        $this->assertSame(GeocodeStatus::Pending, $customer->geocode_status);
        $this->assertNull($customer->latitude);
        Queue::assertPushed(GeocodeCustomerJob::class, fn (GeocodeCustomerJob $job) => $job->customerId === $customer->id);
    }
}