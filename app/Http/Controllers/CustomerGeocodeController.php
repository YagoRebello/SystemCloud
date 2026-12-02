<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\CustomerGeocodeBatchService;
use App\Services\CustomerGeocodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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

    public function geocodeOne(Customer $customer): RedirectResponse
    {
        set_time_limit(120);

        $outcome = app(CustomerGeocodeService::class)->geocodeCustomer($customer->load('latestMapPoint'));

        if (! $outcome['success']) {
            return back()->withErrors(['geocode' => $outcome['message']]);
        }

        return back()->with('status', $outcome['message'].' ('.$outcome['latitude'].', '.$outcome['longitude'].')');
    }
}