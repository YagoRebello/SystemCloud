<?php

namespace App\Services;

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

        $geocoder = app(CustomerGeocodeService::class);

        foreach ($customers as $customer) {
            $customer->loadMissing('latestMapPoint');
            $outcome = $geocoder->geocodeCustomer($customer);

            if ($outcome['success']) {
                $batch['success']++;
            } elseif (str_contains($outcome['message'], 'sem endereço')) {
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