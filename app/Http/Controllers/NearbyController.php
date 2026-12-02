<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Support\CustomerCode;
use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NearbyController extends Controller
{
    public function index(Request $request): View
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $radius = (float) ($request->input('radius') ?: $request->user()->default_radius_km ?: 10);
        $hasGeo = $lat !== null && $lng !== null;

        $hasFieldFilters = $request->filled('code')
            || $request->filled('city')
            || $request->filled('neighborhood')
            || $request->filled('region');

        $customers = collect();

        if ($hasGeo || $hasFieldFilters) {
            $query = $this->filteredCustomers($request);

            if ($hasGeo) {
                $query->located();
            }

            $customers = $query->get();

            if ($hasGeo) {
                $customers = $customers
                    ->map(function (Customer $customer) use ($lat, $lng) {
                        $customer->distance_km = Geo::haversineKm($lat, $lng, (float) $customer->latitude, (float) $customer->longitude);

                        return $customer;
                    })
                    ->filter(fn (Customer $customer) => $customer->distance_km <= $radius)
                    ->sortBy('distance_km')
                    ->values();
            } else {
                $customers = $customers->sortBy(fn (Customer $customer) => $customer->displayName())->values();
            }
        }

        return view('nearby.index', [
            'customers' => $customers,
            'lat' => $lat,
            'lng' => $lng,
            'radius' => $radius,
            'hasGeo' => $hasGeo,
            'cities' => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'neighborhoods' => Customer::query()->whereNotNull('neighborhood')->distinct()->orderBy('neighborhood')->pluck('neighborhood'),
            'regions' => Customer::query()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region'),
            'hasFieldFilters' => $hasFieldFilters,
        ]);
    }

    /**
     * @return Builder<Customer>
     */
    private function filteredCustomers(Request $request): Builder
    {
        $code = $request->filled('code')
            ? CustomerCode::normalize($request->string('code')->toString())
            : null;

        return Customer::query()
            ->when($code, fn ($query) => $query->where('code', $code))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('neighborhood'), fn ($query) => $query->where('neighborhood', $request->string('neighborhood')))
            ->when($request->filled('region'), fn ($query) => $query->where('region', $request->string('region')))
            ->when($request->boolean('pending_only'), fn ($query) => $query->where('visit_status', VisitStatus::Pending));
    }
}