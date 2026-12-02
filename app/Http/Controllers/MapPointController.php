<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\MapPoint;
use App\Services\MapPointRemovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MapPointController extends Controller
{
    public function __construct(
        private MapPointRemovalService $removal,
    ) {
    }
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $points = MapPoint::query()
            ->with('customer')
            ->when($request->filled('source'), fn ($query) => $query->where('source_filename', $request->string('source')))
            ->when($request->query('link_status') === 'unlinked', fn ($query) => $query->whereNull('customer_id'))
            ->when($request->query('link_status') === 'linked', fn ($query) => $query->whereNotNull('customer_id'))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('folder_path', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate(40)
            ->withQueryString();

        $customerIds = $points->getCollection()->pluck('customer_id')->filter()->unique();
        $codes = $points->getCollection()->pluck('name')->filter()->unique();

        return view('map-points.index', [
            'points' => $points,
            'customers' => Customer::query()
                ->where(function ($query) use ($customerIds, $codes) {
                    if ($customerIds->isNotEmpty()) {
                        $query->whereIn('id', $customerIds);
                    }
                    if ($codes->isNotEmpty()) {
                        $query->orWhereIn('code', $codes);
                    }
                })
                ->orderByRaw('COALESCE(trade_name, legal_name, code)')
                ->get(),
            'sources' => MapPoint::query()->whereNotNull('source_filename')->distinct()->orderBy('source_filename')->pluck('source_filename'),
            'totals' => [
                'all' => MapPoint::query()->count(),
                'linked' => MapPoint::query()->whereNotNull('customer_id')->count(),
                'unlinked' => MapPoint::query()->whereNull('customer_id')->count(),
            ],
        ]);
    }

    public function update(Request $request, MapPoint $mapPoint): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
        ]);

        $mapPoint->update([
            'customer_id' => $data['customer_id'] ?? null,
            'match_confirmed' => filled($data['customer_id'] ?? null),
            'match_confidence' => filled($data['customer_id'] ?? null) ? 'manual' : 'none',
        ]);

        if (! empty($data['customer_id'])) {
            $customer = Customer::query()->find($data['customer_id']);
            if ($customer && ! $customer->hasCoordinates()) {
                $customer->update([
                    'latitude' => $mapPoint->latitude,
                    'longitude' => $mapPoint->longitude,
                ]);
            }
        }

        return back()->with('status', 'Vínculo atualizado.');
    }

    public function destroy(MapPoint $mapPoint): RedirectResponse
    {
        $this->removal->removePoint($mapPoint);

        return back()->with('status', 'Ponto KML removido.');
    }

    public function destroyBySource(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', 'string', 'max:255'],
        ]);

        $count = $this->removal->removeBySourceFilename($data['source']);
        if ($count === 0) {
            return back()->withErrors(['source' => 'Nenhum ponto encontrado para este arquivo.']);
        }

        return redirect()
            ->route('map-points.index')
            ->with('status', "Removidos {$count} ponto(s) do arquivo KML.");
    }
}
