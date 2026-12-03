<?php

namespace App\Observers;

use App\Enums\GeocodeStatus;
use App\Jobs\GeocodeCustomerJob;
use App\Models\Customer;
use App\Support\CustomerAddressGeocodeHash;

class CustomerObserver
{
    public function saving(Customer $customer): void
    {
        if (! $customer->exists) {
            $customer->address_geocode_hash = $customer->computeAddressGeocodeHash();

            if ($customer->geocode_status === null) {
                if ($customer->hasCoordinates()) {
                    $customer->geocode_status = GeocodeStatus::Located;
                } elseif (CustomerAddressGeocodeHash::hasGeocodableAddress($customer)) {
                    $customer->geocode_status = GeocodeStatus::Pending;
                } else {
                    $customer->geocode_status = GeocodeStatus::Insufficient;
                }
            }

            return;
        }

        $addressFields = ['address', 'number', 'zip_code', 'city', 'state', 'neighborhood'];
        $dirty = false;
        foreach ($addressFields as $field) {
            if ($customer->isDirty($field)) {
                $dirty = true;
                break;
            }
        }

        if (! $dirty) {
            return;
        }

        $newHash = $customer->computeAddressGeocodeHash();
        if ($newHash === $customer->getOriginal('address_geocode_hash')) {
            return;
        }

        $customer->geocode_status = GeocodeStatus::Pending;
        $customer->geocode_message = null;
        $customer->latitude = null;
        $customer->longitude = null;
        $customer->geocoded_at = null;
        $customer->address_geocode_hash = $newHash;
    }

    public function created(Customer $customer): void
    {
        if ($customer->geocode_status === GeocodeStatus::Pending) {
            GeocodeCustomerJob::dispatch($customer->id)->afterCommit();
        }
    }

    public function updated(Customer $customer): void
    {
        if (
            $customer->wasChanged('geocode_status')
            && $customer->geocode_status === GeocodeStatus::Pending
            && ! $customer->hasCoordinates()
        ) {
            GeocodeCustomerJob::dispatch($customer->id)->afterCommit();
        }
    }
}