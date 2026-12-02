<?php

namespace App\Services;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Support\CustomerCode;
use App\Support\Geo;
use App\Support\SaoPauloZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class NearbyCustomerQuery
{
    /**
     * @return Collection<int, Customer>
     */
    public function locatedMatches(Request $request, ?float $lat, ?float $lng, float $radius, bool $hasGeo): Collection
    {
        $query = $this->baseQuery($request)
            ->with('latestMapPoint')
            ->withRouteLocation();

        $customers = $query->get()
            ->each(fn (Customer $customer) => $customer->applyEffectiveCoordinates())
            ->filter(fn (Customer $customer) => $customer->hasCoordinates())
            ->values();

        if ($request->filled('region')) {
            $zone = $request->string('region')->toString();
            $customers = $customers->filter(
                fn (Customer $customer) => SaoPauloZone::customerMatchesZone($customer, $zone)
            )->values();
        }

        if ($hasGeo && $lat !== null && $lng !== null) {
            return $customers
                ->map(function (Customer $customer) use ($lat, $lng) {
                    $customer->distance_km = Geo::haversineKm($lat, $lng, (float) $customer->latitude, (float) $customer->longitude);

                    return $customer;
                })
                ->filter(fn (Customer $customer) => $customer->distance_km <= $radius)
                ->sortBy('distance_km')
                ->values();
        }

        return $customers->sortBy(fn (Customer $customer) => $customer->displayName())->values();
    }

    /**
     * Clientes encontrados por código/endereço mas ainda sem coordenadas.
     *
     * @return Collection<int, Customer>
     */
    public function unlocatedMatches(Request $request): Collection
    {
        if (! $request->filled('code') && ! $request->filled('q')) {
            return collect();
        }

        $customers = $this->baseQuery($request)
            ->with('latestMapPoint')
            ->get()
            ->each(fn (Customer $customer) => $customer->applyEffectiveCoordinates())
            ->filter(fn (Customer $customer) => ! $customer->hasCoordinates())
            ->values();

        if ($request->filled('region')) {
            $zone = $request->string('region')->toString();
            $customers = $customers->filter(
                fn (Customer $customer) => SaoPauloZone::customerMatchesZone($customer, $zone)
            )->values();
        }

        return $customers;
    }

    /**
     * @return Builder<Customer>
     */
    private function baseQuery(Request $request): Builder
    {
        $code = $request->filled('code')
            ? CustomerCode::normalize($request->string('code')->toString())
            : null;

        return Customer::query()
            ->when($code, fn ($query) => $query->where('code', $code))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('neighborhood'), fn ($query) => $query->where('neighborhood', $request->string('neighborhood')))
            ->when($request->filled('zip_code'), fn ($query) => $query->zipMatches($request->string('zip_code')->toString()))
            ->search($request->string('q')->trim()->toString())
            ->when($request->boolean('pending_only', false), fn ($query) => $query->where('visit_status', VisitStatus::Pending));
    }
}