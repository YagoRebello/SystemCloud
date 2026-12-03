<?php

namespace App\Services;

use App\Enums\GeocodeStatus;
use App\Models\Customer;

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
            ->needsGeocode()
            ->orderBy('id');

        $total = (clone $query)->count();
        $customers = (clone $query)->skip($offset)->take($batchSize)->get();

        $batch = ['success' => 0, 'failed' => 0, 'skipped' => 0];

        $geocoder = app(CustomerGeocodeService::class);

        foreach ($customers as $customer) {
            $outcome = $geocoder->geocodeCustomer($customer);

            if ($outcome['success'] && ! ($outcome['skipped'] ?? false)) {
                $batch['success']++;
            } elseif (($outcome['status'] ?? null) === GeocodeStatus::Insufficient) {
                $batch['skipped']++;
            } elseif ($outcome['skipped'] ?? false) {
                $batch['skipped']++;
            } else {
                $batch['failed']++;
            }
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