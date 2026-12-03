<?php

namespace App\Support;

use App\Models\Customer;

class CustomerAddressGeocodeHash
{
    /**
     * @param  array<string, mixed>|Customer  $source
     */
    public static function compute(array|Customer $source): string
    {
        if ($source instanceof Customer) {
            $source = [
                'address' => $source->address,
                'number' => $source->number,
                'zip_code' => $source->zip_code,
                'city' => $source->city,
                'state' => $source->state,
                'neighborhood' => $source->neighborhood,
            ];
        }

        $parts = array_map(
            fn ($value) => mb_strtolower(trim((string) $value)),
            [
                $source['address'] ?? '',
                $source['number'] ?? '',
                $source['zip_code'] ?? '',
                $source['city'] ?? '',
                $source['state'] ?? '',
                $source['neighborhood'] ?? '',
            ],
        );

        return hash('sha256', implode('|', $parts));
    }

    public static function hasGeocodableAddress(Customer $customer): bool
    {
        if (filled($customer->address) || filled($customer->zip_code)) {
            return true;
        }

        return filled($customer->city) && filled($customer->neighborhood);
    }
}