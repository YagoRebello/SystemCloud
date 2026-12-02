<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerGeocodeBatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerGeocodeController extends Controller
{
    public function batch(Request $request): View
    {
        $pending = Customer::query()
            ->where(function ($query) {
                $query->whereNull('latitude')->orWhereNull('longitude');
            })
            ->count();

        return view('geocode.batch', [
            'pending' => $pending,
            'batchSize' => CustomerGeocodeBatchService::DEFAULT_BATCH_SIZE,
        ]);
    }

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
            'redirect' => $result['done'] ? route('map.index') : null,
        ]);
    }
}