<?php

namespace App\Http\Controllers;

use App\Enums\CustomerStatus;
use App\Enums\VisitStatus;
use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $hasGeo = $lat !== null && $lng !== null;
        $radius = $request->filled('radius') ? (float) $request->input('radius') : null;
        $sortDistance = $request->string('sort')->toString() === 'distance';

        $query = Customer::query()
            ->search($request->string('q')->toString())
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('neighborhood'), fn ($query) => $query->where('neighborhood', $request->string('neighborhood')))
            ->when($request->filled('region'), fn ($query) => $query->where('region', $request->string('region')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('visit_status'), fn ($query) => $query->where('visit_status', $request->string('visit_status')))
            ->when($request->boolean('without_location'), fn ($query) => $query->where(function ($inner) {
                $inner->whereNull('latitude')->orWhereNull('longitude');
            }));

        if ($hasGeo) {
            $query->withDistanceKm($lat, $lng);

            if ($radius !== null && $radius > 0) {
                $query->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->havingRaw('distance_km <= ?', [$radius]);
            }

            if ($sortDistance) {
                $query->orderByRaw('distance_km IS NULL')
                    ->orderBy('distance_km');
            } else {
                $query->orderByRaw('COALESCE(trade_name, legal_name, code)');
            }
        } else {
            $query->orderByRaw('COALESCE(trade_name, legal_name, code)');
        }

        return view('customers.index', [
            'customers' => $query->paginate(20)->withQueryString(),
            'cities' => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'neighborhoods' => Customer::query()->whereNotNull('neighborhood')->distinct()->orderBy('neighborhood')->pluck('neighborhood'),
            'regions' => Customer::query()->whereNotNull('region')->distinct()->orderBy('region')->pluck('region'),
            'statuses' => CustomerStatus::cases(),
            'visitStatuses' => VisitStatus::cases(),
            'lat' => $lat,
            'lng' => $lng,
            'hasGeo' => $hasGeo,
            'radius' => $radius,
            'sortDistance' => $sortDistance,
            'radiusOptions' => [5, 10, 20, 50],
        ]);
    }

    public function create(): View
    {
        return view('customers.create', $this->formData(new Customer([
            'status' => CustomerStatus::Active,
            'visit_status' => VisitStatus::Pending,
        ])));
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        $customer = Customer::query()->create($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', 'Cliente cadastrado.');
    }

    public function show(Customer $customer): View
    {
        $customer->load(['visits.user', 'mapPoints']);

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', $this->formData($customer));
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)->with('status', 'Cliente atualizado.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'Cliente excluído.');
    }

    private function formData(Customer $customer): array
    {
        return [
            'customer' => $customer,
            'statuses' => CustomerStatus::cases(),
            'visitStatuses' => VisitStatus::cases(),
        ];
    }
}
