<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\MapPoint;
use Illuminate\Support\Facades\DB;

class MapPointRemovalService
{
    public function removePoint(MapPoint $mapPoint): void
    {
        DB::transaction(function () use ($mapPoint) {
            $customerId = $mapPoint->customer_id;
            $lat = $mapPoint->latitude;
            $lng = $mapPoint->longitude;

            $mapPoint->delete();

            if ($customerId) {
                $this->syncCustomerCoordinates((int) $customerId, $lat, $lng);
            }
        });
    }

    /**
     * @return int Número de pontos removidos
     */
    public function removeBySourceFilename(string $sourceFilename): int
    {
        $points = MapPoint::query()
            ->where('source_filename', $sourceFilename)
            ->get();

        if ($points->isEmpty()) {
            return 0;
        }

        $affectedCustomerIds = $points->pluck('customer_id')->filter()->unique()->values();

        DB::transaction(function () use ($points, $affectedCustomerIds) {
            foreach ($points as $point) {
                $point->delete();
            }

            foreach ($affectedCustomerIds as $customerId) {
                $this->syncCustomerCoordinates((int) $customerId);
            }
        });

        return $points->count();
    }

    private function syncCustomerCoordinates(int $customerId, ?float $removedLat = null, ?float $removedLng = null): void
    {
        $customer = Customer::query()->find($customerId);
        if (! $customer) {
            return;
        }

        $coordsCameFromRemoved = $removedLat !== null
            && $removedLng !== null
            && $customer->latitude !== null
            && $customer->longitude !== null
            && abs((float) $customer->latitude - $removedLat) < 0.00001
            && abs((float) $customer->longitude - $removedLng) < 0.00001;

        if ($removedLat !== null && $removedLng !== null && ! $coordsCameFromRemoved) {
            return;
        }

        $replacement = MapPoint::query()
            ->where('customer_id', $customerId)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByDesc('updated_at')
            ->first();

        if ($replacement) {
            $customer->update([
                'latitude' => $replacement->latitude,
                'longitude' => $replacement->longitude,
            ]);

            return;
        }

        $customer->update([
            'latitude' => null,
            'longitude' => null,
        ]);
    }
}