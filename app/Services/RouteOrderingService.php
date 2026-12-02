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
    /**
     * @param  array<int, int>  $selectionOrder customer_id => position in form
     */
    public function byProximity(Collection $customers, float $originLat, float $originLng, array $selectionOrder = []): Collection
    {
        $located = $customers
            ->filter(fn (Customer $customer) => $customer->hasCoordinates())
            ->sortBy(fn (Customer $customer) => Geo::haversineKm(
                $originLat,
                $originLng,
                (float) $customer->latitude,
                (float) $customer->longitude
            ))
            ->values();

        $unlocated = $customers
            ->filter(fn (Customer $customer) => ! $customer->hasCoordinates())
            ->sortBy(fn (Customer $customer) => $selectionOrder[$customer->id] ?? PHP_INT_MAX)
            ->values();

        return $located->concat($unlocated)->values();
    }

    /**
     * Heurística nearest-neighbor. Não é otimização completa de rota (TSP).
     *
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Customer>
     */
    /**
     * @param  array<int, int>  $selectionOrder
     */
    public function nearestNeighbor(Collection $customers, float $originLat, float $originLng, array $selectionOrder = []): Collection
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

        $unlocated = $customers
            ->filter(fn (Customer $customer) => ! $customer->hasCoordinates())
            ->sortBy(fn (Customer $customer) => $selectionOrder[$customer->id] ?? PHP_INT_MAX)
            ->values();

        return $ordered->concat($unlocated)->values();
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  array<int>  $customerIdsInOrder
     * @return Collection<int, Customer>
     */
    public function manual(Collection $customers, array $customerIdsInOrder): Collection
    {
        $byId = $customers->keyBy('id');
        $ordered = collect();

        foreach ($customerIdsInOrder as $id) {
            if ($byId->has($id)) {
                $ordered->push($byId->get($id));
            }
        }

        foreach ($customers as $customer) {
            if (! $ordered->contains('id', $customer->id)) {
                $ordered->push($customer);
            }
        }

        return $ordered->values();
    }
}
