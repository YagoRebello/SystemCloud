<?php

namespace App\Jobs;

use App\Enums\GeocodeRunStatus;
use App\Models\GeocodeRun;
use App\Services\GeocodeDispatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchGeocodeBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;

    public function __construct(
        public int $geocodeRunId,
        public int $offset = 0,
    ) {
        $this->onQueue('geocode');
    }

    public function handle(GeocodeDispatchService $dispatch): void
    {
        $run = GeocodeRun::query()->find($this->geocodeRunId);
        if ($run === null || $run->status !== GeocodeRunStatus::Running) {
            return;
        }

        $customers = $dispatch
            ->eligibleQuery((bool) $run->reprocess_failed)
            ->orderBy('id')
            ->skip($this->offset)
            ->take(GeocodeDispatchService::WAVE_SIZE)
            ->pluck('id');

        if ($customers->isEmpty()) {
            return;
        }

        foreach ($customers as $customerId) {
            GeocodeCustomerJob::dispatch($customerId, $run->id, (bool) $run->reprocess_failed);
        }

        self::dispatch($run->id, $this->offset + $customers->count())
            ->delay(now()->addSeconds(2));
    }
}