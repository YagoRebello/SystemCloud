<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\NearbyCustomerQuery;
use App\Support\SaoPauloZone;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NearbyController extends Controller
{
    public function __construct(
        private NearbyCustomerQuery $query,
    ) {
    }

    public function index(Request $request): View
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $radius = (float) ($request->input('radius') ?: $request->user()->default_radius_km ?: 10);
        $hasGeo = $lat !== null && $lng !== null;

        $hasFieldFilters = $request->filled('code')
            || $request->filled('q')
            || $request->filled('city')
            || $request->filled('neighborhood')
            || $request->filled('region')
            || $request->filled('zip_code');

        $customers = collect();
        $unlocated = collect();

        if ($hasGeo || $hasFieldFilters) {
            $customers = $this->query->locatedMatches($request, $lat, $lng, $radius, $hasGeo);
            $unlocated = $this->query->unlocatedMatches($request)
                ->reject(fn (Customer $customer) => $customers->contains('id', $customer->id))
                ->values();
        }

        return view('nearby.index', [
            'customers' => $customers,
            'unlocated' => $unlocated,
            'lat' => $lat,
            'lng' => $lng,
            'radius' => $radius,
            'hasGeo' => $hasGeo,
            'cities' => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'neighborhoods' => Customer::query()->whereNotNull('neighborhood')->distinct()->orderBy('neighborhood')->pluck('neighborhood'),
            'regions' => collect(SaoPauloZone::standardZones())
                ->merge(Customer::query()->whereNotNull('region')->distinct()->pluck('region'))
                ->unique()
                ->sort()
                ->values(),
            'hasFieldFilters' => $hasFieldFilters,
        ]);
    }
}