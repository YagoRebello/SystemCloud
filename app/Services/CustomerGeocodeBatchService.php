<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\MapPoint;
use Illuminate\Support\Facades\DB;

class CustomerGeocodeBatchService
{
    public const DEFAULT_BATCH_SIZE = 15;

    /**
     * @return array{done: bool, processed: int, total: int, batch: array{success: int, failed: int, skipped: int}}
     */
    public function runBatch(int $offset, int $batchSize = self::DEFAULT_BATCH_SIZE): array
    {
        $batchSize = max(1, $batchSize);

        $query = Customer::query()
            ->where(function ($inner) {
                $inner->whereNull('latitude')->orWhereNull('longitude');
            })
            ->where(function ($inner) {
                $inner->whereNotNull('address')
                    ->orWhereNotNull('city')
                    ->orWhereNotNull('zip_code');
            })
            ->orderBy('id');

        $total = (clone $query)->count();
        $customers = (clone $query)->skip($offset)->take($batchSize)->get();

        $batch = ['success' => 0, 'failed' => 0, 'skipped' => 0];

        /** @var GeocodingService $geocoding */
        $geocoding = app(GeocodingService::class);

        foreach ($customers as $customer) {
            $candidates = $customer->geocodeQueryCandidates();
            if ($candidates === []) {
                $batch['skipped']++;

                continue;
            }

            $context = $customer->geocodeContext();
            $result = null;
            foreach ($candidates as $candidate) {
                $result = $geocoding->geocode($candidate, $context);
                if ($result !== null) {
                    break;
                }
            }

            if ($result === null) {
                $batch['failed']++;

                continue;
            }

            DB::transaction(function () use ($customer, $result) {
                $customer->update([
                    'latitude' => $result['latitude'],
                    'longitude' => $result['longitude'],
                ]);

                MapPoint::query()
                    ->where('customer_id', $customer->id)
                    ->update([
                        'latitude' => $result['latitude'],
                        'longitude' => $result['longitude'],
                    ]);
            });

            $batch['success']++;
        }

        $processed = min($total, $offset + $customers->count());

        return [
            'done' => $processed >= $total,
            'processed' => $processed,
            'total' => $total,
            'batch' => $batch,
        ];
    }
}