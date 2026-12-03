<?php

namespace App\Jobs;

use App\Enums\GeocodeStatus;
use App\Models\Customer;
use App\Models\GeocodeRun;
use App\Services\CustomerGeocodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GeocodeCustomerJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public int $customerId,
        public ?int $geocodeRunId = null,
        public bool $force = false,
    ) {
        $this->onQueue('geocode');
    }

    public function uniqueId(): string
    {
        return 'geocode-customer-'.$this->customerId;
    }

    public function handle(CustomerGeocodeService $geocoder): void
    {
        $customer = Customer::query()->find($this->customerId);
        if ($customer === null) {
            return;
        }

        $outcome = $geocoder->geocodeCustomer($customer, $this->force);
        $status = $customer->fresh()?->geocode_status;

        if ($this->geocodeRunId !== null && ! ($outcome['skipped'] ?? false)) {
            $run = GeocodeRun::query()->find($this->geocodeRunId);
            $run?->recordProcessed($status instanceof GeocodeStatus ? $status : null);
        }
    }
}