<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\GeocodeRun;
use App\Services\CustomerGeocodeBatchService;
use App\Services\CustomerGeocodeService;
use App\Services\GeocodeDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerGeocodeController extends Controller
{
    public function batch(Request $request, GeocodeDispatchService $dispatch): View
    {
        $stats = $dispatch->globalStats();
        $activeRun = GeocodeRun::activeRun();

        return view('geocode.batch', [
            'stats' => $stats,
            'activeRun' => $activeRun,
            'batchSize' => CustomerGeocodeBatchService::DEFAULT_BATCH_SIZE,
            'pendingLegacy' => Customer::query()->needsGeocode()->count(),
        ]);
    }

    public function status(GeocodeDispatchService $dispatch): JsonResponse
    {
        $activeRun = GeocodeRun::activeRun();

        return response()->json([
            'stats' => $dispatch->globalStats(),
            'run' => $activeRun ? [
                'id' => $activeRun->id,
                'status' => $activeRun->status->value,
                'total' => $activeRun->total,
                'processed' => $activeRun->processed,
                'located' => $activeRun->located,
                'failed' => $activeRun->failed,
                'insufficient' => $activeRun->insufficient,
                'progress_percent' => $activeRun->progressPercent(),
                'started_at' => $activeRun->started_at?->toIso8601String(),
                'finished_at' => $activeRun->finished_at?->toIso8601String(),
            ] : null,
        ]);
    }

    public function start(Request $request, GeocodeDispatchService $dispatch): JsonResponse
    {
        $data = $request->validate([
            'reprocess_failed' => ['sometimes', 'boolean'],
        ]);

        try {
            $run = $dispatch->startForUser(
                $request->user(),
                (bool) ($data['reprocess_failed'] ?? false),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        }

        return response()->json([
            'run_id' => $run->id,
            'status' => $run->status->value,
            'total' => $run->total,
        ], 202);
    }

    public function reprocessPending(Request $request, GeocodeDispatchService $dispatch): JsonResponse
    {
        $request->merge(['reprocess_failed' => true]);

        return $this->start($request, $dispatch);
    }

    /** @deprecated Modo manual (aba aberta) — preferir filas. */
    public function runBatch(Request $request): JsonResponse
    {
        set_time_limit(300);

        $data = $request->validate([
            'offset' => ['required', 'integer', 'min:0'],
        ]);

        $batchSize = CustomerGeocodeBatchService::DEFAULT_BATCH_SIZE;

        try {
            $result = app(CustomerGeocodeBatchService::class)->runBatch(
                (int) $data['offset'],
                $batchSize,
            );
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'error' => 'Falha ao geocodificar o lote: '.$e->getMessage(),
            ], 500);
        }

        return response()->json([
            ...$result,
            'redirect' => $result['done'] ? route('geocode.batch') : null,
        ]);
    }

    public function geocodeOne(Customer $customer): RedirectResponse
    {
        set_time_limit(120);

        $outcome = app(CustomerGeocodeService::class)->geocodeCustomer($customer, force: true);

        if (! $outcome['success']) {
            return back()->withErrors(['geocode' => $outcome['message']]);
        }

        $coords = $outcome['latitude'] !== null
            ? ' ('.$outcome['latitude'].', '.$outcome['longitude'].')'
            : '';

        return back()->with('status', $outcome['message'].$coords);
    }
}