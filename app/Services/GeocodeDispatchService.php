<?php

namespace App\Services;

use App\Enums\GeocodeRunStatus;
use App\Enums\GeocodeStatus;
use App\Jobs\DispatchGeocodeBatchJob;
use App\Models\Customer;
use App\Models\GeocodeRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class GeocodeDispatchService
{
    public const WAVE_SIZE = 50;

    public function startForUser(User $user, bool $reprocessFailed = false): GeocodeRun
    {
        if (GeocodeRun::activeRun()) {
            throw new \RuntimeException('Já existe uma geocodificação em andamento.');
        }

        $total = $this->eligibleQuery($reprocessFailed)->count();

        $run = GeocodeRun::query()->create([
            'user_id' => $user->id,
            'status' => GeocodeRunStatus::Running,
            'total' => $total,
            'reprocess_failed' => $reprocessFailed,
            'started_at' => now(),
        ]);

        if ($total === 0) {
            $run->update([
                'status' => GeocodeRunStatus::Completed,
                'finished_at' => now(),
            ]);

            return $run;
        }

        DispatchGeocodeBatchJob::dispatch($run->id, 0);

        return $run;
    }

    /**
     * @return Builder<Customer>
     */
    public function eligibleQuery(bool $reprocessFailed = false): Builder
    {
        return Customer::query()
            ->needsGeocode($reprocessFailed)
            ->where(function (Builder $inner) {
                $inner->whereNotNull('address')
                    ->orWhereNotNull('zip_code')
                    ->orWhere(function (Builder $addr) {
                        $addr->whereNotNull('city')->whereNotNull('neighborhood');
                    });
            });
    }

    public function globalStats(): array
    {
        $total = Customer::query()->count();

        $located = Customer::query()->where('geocode_status', GeocodeStatus::Located)->count();
        $pending = Customer::query()->where('geocode_status', GeocodeStatus::Pending)->count();
        $failed = Customer::query()->where('geocode_status', GeocodeStatus::Failed)->count();
        $insufficient = Customer::query()->where('geocode_status', GeocodeStatus::Insufficient)->count();

        return [
            'total' => $total,
            'located' => $located,
            'pending' => $pending,
            'failed' => $failed,
            'insufficient' => $insufficient,
            'not_located' => $failed + $insufficient,
        ];
    }
}