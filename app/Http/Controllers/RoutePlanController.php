<?php

namespace App\Http\Controllers;

use App\Enums\RoutePlanStatus;
use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\RoutePlan;
use App\Models\RouteStop;
use App\Services\OsrmRoutingService;
use App\Services\RouteCustomerQuery;
use App\Services\RouteOrderingService;
use App\Support\Geo;
use App\Support\SaoPauloZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use RuntimeException;

class RoutePlanController extends Controller
{
    public function __construct(
        private RouteOrderingService $ordering,
        private OsrmRoutingService $osrm,
        private RouteCustomerQuery $routeCustomers,
    ) {
    }

    public function index(Request $request): View
    {
        $plan = RoutePlan::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [RoutePlanStatus::Draft, RoutePlanStatus::Active])
            ->latest()
            ->first();

        if ($plan) {
            $plan->load(['stops.customer']);
        }

        $lat = $request->filled('lat') ? (float) $request->input('lat') : null;
        $lng = $request->filled('lng') ? (float) $request->input('lng') : null;
        $hasGeo = $lat !== null && $lng !== null;

        $available = $this->routeCustomers->forSelection($request);

        if ($hasGeo) {
            $available = $available
                ->map(function (Customer $customer) use ($lat, $lng) {
                    if ($customer->hasCoordinates()) {
                        $customer->distance_km = Geo::haversineKm(
                            $lat,
                            $lng,
                            (float) $customer->latitude,
                            (float) $customer->longitude
                        );
                    } else {
                        $customer->distance_km = null;
                    }

                    return $customer;
                })
                ->sortBy([
                    fn (Customer $customer) => $customer->distance_km === null ? 1 : 0,
                    'distance_km',
                    fn (Customer $customer) => $customer->displayName(),
                ])
                ->values();
        } else {
            $available = $available
                ->sortBy(fn (Customer $customer) => $customer->displayName())
                ->values();
        }

        $stopsWithoutGps = 0;
        $mapStops = collect();

        if ($plan) {
            foreach ($plan->stops as $stop) {
                if (! $stop->customer?->hasCoordinates()) {
                    $stopsWithoutGps++;
                }
            }

            $mapStops = $plan->stops->map(fn ($stop) => [
                'lat' => $stop->customer?->latitude,
                'lng' => $stop->customer?->longitude,
                'name' => $stop->customer?->displayName(),
                'position' => $stop->position,
                'neighborhood' => $stop->customer?->neighborhood,
                'suspect' => $this->isSuspectCoordinate($stop->customer, $plan->stops),
            ])->values();
        }

        return view('routes.index', [
            'plan' => $plan,
            'available' => $available,
            'unlocated' => collect(),
            'routeError' => session('route_error'),
            'mapStops' => $mapStops,
            'stopsWithoutGps' => $stopsWithoutGps,
            'cities' => Customer::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'neighborhoods' => Customer::query()->whereNotNull('neighborhood')->distinct()->orderBy('neighborhood')->pluck('neighborhood'),
            'regions' => collect(SaoPauloZone::standardZones())
                ->merge(Customer::query()->whereNotNull('region')->distinct()->pluck('region'))
                ->unique()
                ->sort()
                ->values(),
            'lat' => $lat,
            'lng' => $lng,
            'hasGeo' => $hasGeo,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_ids' => ['required', 'array', 'min:1'],
            'customer_ids.*' => ['exists:customers,id'],
            'order_mode' => ['required', 'in:manual,proximity,efficient'],
            'filter_code' => ['nullable', 'string', 'max:80'],
            'filter_city' => ['nullable', 'string', 'max:120'],
            'filter_neighborhood' => ['nullable', 'string', 'max:120'],
            'filter_region' => ['nullable', 'string', 'max:120'],
            'filter_zip_code' => ['nullable', 'string', 'max:16'],
            'filter_q' => ['nullable', 'string', 'max:200'],
            'pending_only' => ['sometimes', 'boolean'],
            'origin_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'origin_longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $selectionOrder = [];
        foreach (array_map('intval', $data['customer_ids']) as $index => $id) {
            $selectionOrder[$id] = $index;
        }

        $customers = Customer::query()
            ->whereIn('id', $data['customer_ids'])
            ->get()
            ->values();

        if ($customers->isEmpty()) {
            return back()
                ->withErrors(['customer_ids' => 'Nenhum cliente selecionado.'])
                ->withInput();
        }

        [$lat, $lng] = $this->resolveRouteOrigin(
            $customers,
            $data['order_mode'],
            isset($data['origin_latitude']) ? (float) $data['origin_latitude'] : null,
            isset($data['origin_longitude']) ? (float) $data['origin_longitude'] : null,
        );

        $ordered = match ($data['order_mode']) {
            'proximity' => $lat !== null && $lng !== null
                ? $this->ordering->byProximity($customers, $lat, $lng, $selectionOrder)
                : $this->ordering->manual($customers, array_map('intval', $data['customer_ids'])),
            'efficient' => $lat !== null && $lng !== null
                ? $this->ordering->nearestNeighbor($customers, $lat, $lng, $selectionOrder)
                : $this->ordering->manual($customers, array_map('intval', $data['customer_ids'])),
            default => $this->ordering->manual($customers, array_map('intval', $data['customer_ids'])),
        };

        RoutePlan::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', [RoutePlanStatus::Draft, RoutePlanStatus::Active])
            ->update(['status' => RoutePlanStatus::Completed]);

        $plan = RoutePlan::query()->create([
            'user_id' => $request->user()->id,
            'name' => 'Rota '.now()->format('d/m H:i'),
            'status' => RoutePlanStatus::Active,
            'origin_latitude' => $lat,
            'origin_longitude' => $lng,
            'current_stop' => 1,
        ]);

        foreach ($ordered->values() as $index => $customer) {
            RouteStop::query()->create([
                'route_plan_id' => $plan->id,
                'customer_id' => $customer->id,
                'position' => $index + 1,
                'status' => VisitStatus::Pending,
            ]);
        }

        $this->refreshGeometry($plan);

        $withoutGps = $ordered->filter(fn (Customer $c) => ! $c->hasCoordinates())->count();
        $status = $withoutGps > 0
            ? "Rota planejada. {$withoutGps} parada(s) sem GPS — traçado no mapa só entre paradas geocodificadas."
            : 'Rota planejada.';

        return redirect()
            ->route('routes.index', array_filter([
                'code' => $data['filter_code'] ?? null,
                'city' => $data['filter_city'] ?? null,
                'neighborhood' => $data['filter_neighborhood'] ?? null,
                'region' => $data['filter_region'] ?? null,
                'zip_code' => $data['filter_zip_code'] ?? null,
                'q' => $data['filter_q'] ?? null,
                'pending_only' => $request->boolean('pending_only') ? 1 : null,
                'lat' => $data['origin_latitude'] ?? null,
                'lng' => $data['origin_longitude'] ?? null,
            ]))
            ->with('status', $status);
    }

    public function updateSequence(Request $request, RoutePlan $route): RedirectResponse
    {
        $this->authorizePlan($request, $route);

        $data = $request->validate([
            'ordered_ids' => ['required', 'array'],
            'ordered_ids.*' => ['integer'],
        ]);

        foreach ($data['ordered_ids'] as $position => $stopId) {
            RouteStop::query()
                ->where('route_plan_id', $route->id)
                ->whereKey($stopId)
                ->update(['position' => $position + 1]);
        }

        $this->refreshGeometry($route->fresh('stops.customer'));

        return back()->with('status', 'Sequência atualizada.');
    }

    public function destroyStop(Request $request, RoutePlan $route, int $stop): RedirectResponse
    {
        $this->authorizePlan($request, $route);

        $stop = RouteStop::query()
            ->where('route_plan_id', $route->id)
            ->whereKey($stop)
            ->firstOrFail();

        $stop->delete();

        $route->load('stops');
        foreach ($route->stops->values() as $index => $item) {
            $item->update(['position' => $index + 1]);
        }

        $this->refreshGeometry($route->fresh('stops.customer'));

        return back()->with('status', 'Cliente removido da rota.');
    }

    public function completeStop(Request $request, RoutePlan $route, RouteStop $stop): RedirectResponse
    {
        $this->authorizePlan($request, $route);
        abort_unless($stop->route_plan_id === $route->id, 404);

        $stop->update(['status' => VisitStatus::Visited]);
        $stop->customer->update(['visit_status' => VisitStatus::Visited]);

        $next = $route->stops()->where('status', VisitStatus::Pending)->orderBy('position')->first();
        $route->update([
            'current_stop' => $next?->position ?? $stop->position,
            'status' => $next ? RoutePlanStatus::Active : RoutePlanStatus::Completed,
        ]);

        return redirect()
            ->route('visits.create', ['customer_id' => $stop->customer_id, 'status' => VisitStatus::Visited->value])
            ->with('status', 'Visita concluída na rota. Confirme os detalhes.');
    }

    public function recalculate(Request $request, RoutePlan $route): RedirectResponse
    {
        $this->authorizePlan($request, $route);
        $this->refreshGeometry($route->load('stops.customer'));

        return back()->with('status', 'Rota recalculada.');
    }

    private function refreshGeometry(RoutePlan $plan): void
    {
        $plan->loadMissing('stops.customer');
        $points = [];

        if ($plan->hasOrigin()) {
            $points[] = [$plan->origin_latitude, $plan->origin_longitude];
        }

        foreach ($plan->stops as $stop) {
            if ($stop->customer?->hasCoordinates()) {
                $points[] = [$stop->customer->latitude, $stop->customer->longitude];
            }
        }

        if (count($points) < 2) {
            $plan->update([
                'estimated_distance_meters' => null,
                'estimated_duration_seconds' => null,
                'geometry' => null,
            ]);

            return;
        }

        try {
            $result = $this->osrm->route($points);
            $plan->update([
                'estimated_distance_meters' => $result['distance_meters'],
                'estimated_duration_seconds' => $result['duration_seconds'],
                'geometry' => $result['geometry'],
            ]);
        } catch (RuntimeException $e) {
            $plan->update([
                'estimated_distance_meters' => null,
                'estimated_duration_seconds' => null,
                'geometry' => null,
            ]);
            session()->flash('route_error', $e->getMessage());
        }
    }

    private function authorizePlan(Request $request, RoutePlan $route): void
    {
        abort_unless($route->user_id === $request->user()->id, 403);
    }

    /**
     * @param  Collection<int, \App\Models\RouteStop>  $stops
     */
    private function isSuspectCoordinate(?Customer $customer, $stops): bool
    {
        if (! $customer?->hasCoordinates()) {
            return false;
        }

        $neighborhood = mb_strtoupper(trim((string) $customer->neighborhood));
        if (str_contains($neighborhood, 'PIRITUBA') && (float) $customer->longitude > -46.66) {
            return true;
        }

        $located = $stops
            ->map(fn (RouteStop $stop) => $stop->customer)
            ->filter(fn (?Customer $item) => $item?->hasCoordinates());

        if ($located->count() < 2) {
            return false;
        }

        $latSum = $located->sum(fn (Customer $item) => (float) $item->latitude);
        $lngSum = $located->sum(fn (Customer $item) => (float) $item->longitude);
        $centerLat = $latSum / $located->count();
        $centerLng = $lngSum / $located->count();

        $km = Geo::haversineKm($centerLat, $centerLng, (float) $customer->latitude, (float) $customer->longitude);

        return $km > 12;
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @return array{0: ?float, 1: ?float}
     */
    private function resolveRouteOrigin(Collection $customers, string $orderMode, ?float $originLat = null, ?float $originLng = null): array
    {
        if ($originLat !== null && $originLng !== null) {
            return [$originLat, $originLng];
        }

        if (! in_array($orderMode, ['proximity', 'efficient'], true)) {
            return [null, null];
        }

        $located = $customers->filter(fn (Customer $customer) => $customer->hasCoordinates());
        if ($located->isEmpty()) {
            return [null, null];
        }

        $first = $located->first();

        return [(float) $first->latitude, (float) $first->longitude];
    }
}