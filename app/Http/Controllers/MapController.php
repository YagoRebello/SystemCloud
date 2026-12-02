<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapController extends Controller
{
    public function index(Request $request): View
    {
        return view('map.index', [
            'cities' => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'neighborhoods' => Customer::query()->whereNotNull('neighborhood')->distinct()->orderBy('neighborhood')->pluck('neighborhood'),
            'regions' => Customer::query()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region'),
            'visitStatuses' => VisitStatus::cases(),
            'pendingLocation' => Customer::query()->where(function ($query) {
                $query->whereNull('latitude')->orWhereNull('longitude');
            })->count(),
            'locatedTotal' => Customer::query()->located()->count(),
            'filters' => $request->only(['city', 'neighborhood', 'region', 'visit_status']),
        ]);
    }

    public function customers(Request $request): JsonResponse
    {
        $customers = Customer::query()
            ->located()
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('neighborhood'), fn ($query) => $query->where('neighborhood', $request->string('neighborhood')))
            ->when($request->filled('region'), fn ($query) => $query->where('region', $request->string('region')))
            ->when($request->filled('visit_status'), fn ($query) => $query->where('visit_status', $request->string('visit_status')))
            ->get()
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->displayName(),
                'address' => $customer->fullAddress(),
                'neighborhood' => $customer->neighborhood,
                'city' => $customer->city,
                'visit_status' => $customer->visit_status->value,
                'visit_status_label' => $customer->visit_status->label(),
                'latitude' => $customer->latitude,
                'longitude' => $customer->longitude,
                'url' => route('customers.show', $customer),
                'waze' => $customer->wazeUrl(),
                'google' => $customer->googleMapsUrl(),
                'marker_color' => $customer->visit_status->markerColor(),
            ]);

        return response()->json(['customers' => $customers]);
    }
}
