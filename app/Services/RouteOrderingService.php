<?php

namespace App\Services;

use App\Models\Customer;
use App\Support\Geo;
use Illuminate\Support\Collection;

class RouteOrderingService
{
    /**
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Customer>
     */
    public function byProximity(Collection $customers, float $originLat, float $originLng): Collection
    {
        return $customers
            ->filter(fn (Customer $customer) => $customer->hasCoordinates())
            ->sortBy(fn (Customer $customer) => Geo::haversineKm(
                $originLat,
                $originLng,
                (float) $customer->latitude,
                (float) $customer->longitude
            ))
            ->values();
    }

    /**
     * Heurística nearest-neighbor. Não é otimização completa de rota (TSP).
     *
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Customer>
     */
    public function nearestNeighbor(Collection $customers, float $originLat, float $originLng): Collection
    {
        $remaining = $customers->filter(fn (Customer $customer) => $customer->hasCoordinates())->values();
        $ordered = collect();
        $lat = $originLat;
        $lng = $originLng;

        while ($remaining->isNotEmpty()) {
            $next = $remaining->sortBy(fn (Customer $customer) => Geo::haversineKm(
                $lat,
                $lng,
                (float) $customer->latitude,
                (float) $customer->longitude
            ))->first();

            $ordered->push($next);
            $remaining = $remaining->reject(fn (Customer $customer) => $customer->id === $next->id)->values();
            $lat = (float) $next->latitude;
            $lng = (float) $next->longitude;
        }

        return $ordered->values();
    }
}
