<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitRequest;
use App\Models\Customer;
use App\Models\Visit;
use App\Services\VisitWeeklyReportExport;
use App\Support\VisitCustomerFields;
use App\Support\VisitMarketShares;
use App\Support\VisitWeekRange;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitController extends Controller
{
    public function __construct(private VisitWeeklyReportExport $weeklyExport)
    {
    }

    public function index(Request $request): View
    {
        $visits = Visit::query()
            ->with('customer')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('visited_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('visited_at', '<=', $request->date('to')))
            ->when($request->filled('customer_id'), fn ($query) => $query->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('customer_code'), function ($query) use ($request) {
                $term = trim($request->string('customer_code')->toString());
                if ($term === '') {
                    return;
                }
                $like = '%'.$term.'%';
                $query->whereHas('customer', fn ($q) => $q->where('code', 'like', $like));
            })
            ->latest('visited_at')
            ->paginate(20)
            ->withQueryString();

        [$weekFrom, $weekTo] = VisitWeekRange::currentWeekInSaoPaulo();

        return view('visits.index', [
            'visits' => $visits,
            'visitStatuses' => \App\Enums\VisitStatus::cases(),
            'weekFrom' => $weekFrom,
            'weekTo' => $weekTo,
        ]);
    }

    public function create(Request $request): View
    {
        $prefillCustomer = null;
        if ($request->filled('customer_id')) {
            $prefillCustomer = Customer::query()->find($request->integer('customer_id'));
        }

        return view('visits.create', [
            'visitStatuses' => \App\Enums\VisitStatus::cases(),
            'selectedCustomerId' => $prefillCustomer?->id,
            'prefillCustomer' => $prefillCustomer,
            'selectedStatus' => $request->string('status')->toString() ?: \App\Enums\VisitStatus::Visited->value,
            'visit' => null,
        ]);
    }

    public function store(VisitRequest $request): RedirectResponse
    {
        $customer = Customer::query()->findOrFail($request->integer('customer_id'));

        DB::transaction(function () use ($request, $customer) {
            $customer->update(array_merge(
                $request->customerAttributes(),
                ['visit_status' => $request->enum('status', \App\Enums\VisitStatus::class)],
            ));

            Visit::query()->create([
                'customer_id' => $customer->id,
                'user_id' => $request->user()->id,
                'visited_at' => $request->date('visited_at'),
                'status' => $request->validated('status'),
                'attended_by' => $request->validated('attended_by'),
                'notes' => $request->validated('notes'),
                'skip_reason' => $request->validated('skip_reason'),
                'exhaust_shares' => VisitMarketShares::normalizeShareInput(
                    $request->input('exhaust_shares'),
                    VisitMarketShares::EXHAUST_KEYS,
                ),
                'catalyst_shares' => VisitMarketShares::normalizeShareInput(
                    $request->input('catalyst_shares'),
                    VisitMarketShares::CATALYST_KEYS,
                ),
            ]);
        });

        return redirect()->route('visits.index')->with('status', 'Visita registrada.');
    }

    public function edit(Visit $visit): View
    {
        return view('visits.edit', [
            'visit' => $visit->load('customer'),
            'visitStatuses' => \App\Enums\VisitStatus::cases(),
            'selectedCustomerId' => $visit->customer_id,
            'prefillCustomer' => $visit->customer,
            'selectedStatus' => $visit->status->value,
        ]);
    }

    public function update(VisitRequest $request, Visit $visit): RedirectResponse
    {
        abort_unless($visit->user_id === $request->user()->id, 403);

        $customer = Customer::query()->findOrFail($request->integer('customer_id'));

        DB::transaction(function () use ($request, $visit, $customer) {
            $customer->update(array_merge(
                $request->customerAttributes(),
                ['visit_status' => $request->enum('status', \App\Enums\VisitStatus::class)],
            ));

            $visit->update([
                'customer_id' => $customer->id,
                'visited_at' => $request->date('visited_at'),
                'status' => $request->validated('status'),
                'attended_by' => $request->validated('attended_by'),
                'notes' => $request->validated('notes'),
                'skip_reason' => $request->validated('skip_reason'),
                'exhaust_shares' => VisitMarketShares::normalizeShareInput(
                    $request->input('exhaust_shares'),
                    VisitMarketShares::EXHAUST_KEYS,
                ),
                'catalyst_shares' => VisitMarketShares::normalizeShareInput(
                    $request->input('catalyst_shares'),
                    VisitMarketShares::CATALYST_KEYS,
                ),
            ]);
        });

        return redirect()->route('visits.index')->with('status', 'Visita atualizada.');
    }

    public function destroy(Request $request, Visit $visit): RedirectResponse
    {
        abort_unless($visit->user_id === $request->user()->id, 403);

        $visit->delete();

        return redirect()->route('visits.index')->with('status', 'Visita excluída.');
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $q = trim($request->string('q'));
        if (mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $like = '%'.$q.'%';
        $customers = Customer::query()
            ->where(function ($query) use ($like) {
                $query->where('code', 'like', $like)
                    ->orWhere('trade_name', 'like', $like)
                    ->orWhere('legal_name', 'like', $like);
            })
            ->orderByRaw('COALESCE(trade_name, legal_name, code)')
            ->limit(25)
            ->get()
            ->map(fn (Customer $customer) => VisitCustomerFields::toJsonPayload($customer));

        return response()->json($customers);
    }

    public function customerJson(Customer $customer): JsonResponse
    {
        return response()->json(VisitCustomerFields::toJsonPayload($customer));
    }

    public function exportIds(Request $request): JsonResponse
    {
        [$from, $to] = $this->parseExportDateRange($request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]));

        $ids = Visit::query()
            ->where('user_id', $request->user()->id)
            ->where('visited_at', '>=', $from)
            ->where('visited_at', '<=', $to)
            ->orderBy('visited_at')
            ->pluck('id')
            ->values();

        return response()->json(['ids' => $ids]);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        [$from, $to, $visits] = $this->resolvedExportVisits($request);

        return $this->weeklyExport->download($request->user(), $from, $to, $visits);
    }

    public function exportPdf(Request $request)
    {
        [$from, $to, $visits] = $this->resolvedExportVisits($request);

        return Pdf::loadView('visits.report-pdf', [
            'user' => $request->user(),
            'from' => $from,
            'to' => $to,
            'visits' => $visits,
            'generatedAt' => now('America/Sao_Paulo'),
        ])->setPaper('a4', 'portrait')->download(sprintf(
            'relatorio-visitas-%s-a-%s.pdf',
            $from->format('Y-m-d'),
            $to->format('Y-m-d'),
        ));
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: \Illuminate\Support\Collection<int, Visit>}
     */
    private function resolvedExportVisits(Request $request): array
    {
        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'visit_ids' => ['required', 'array', 'min:1'],
            'visit_ids.*' => ['integer', 'exists:visits,id'],
        ]);

        [$from, $to] = $this->parseExportDateRange($data);

        $requestedIds = collect($data['visit_ids'])->unique()->values();

        $visits = Visit::query()
            ->with('customer')
            ->where('user_id', $request->user()->id)
            ->whereIn('id', $requestedIds)
            ->where('visited_at', '>=', $from)
            ->where('visited_at', '<=', $to)
            ->orderBy('visited_at')
            ->get();

        if ($visits->count() !== $requestedIds->count()) {
            abort(422, 'Uma ou mais visitas selecionadas não podem ser exportadas.');
        }

        return [$from, $to, $visits];
    }

    /**
     * @param  array{from: string, to: string}  $data
     * @return array{0: Carbon, 1: Carbon}
     */
    private function parseExportDateRange(array $data): array
    {
        $from = Carbon::parse($data['from'], 'America/Sao_Paulo')->startOfDay();
        $to = Carbon::parse($data['to'], 'America/Sao_Paulo')->endOfDay();

        if ($from->diffInDays($to) > 31) {
            abort(422, 'O período máximo para exportação é de 31 dias.');
        }

        return [$from, $to];
    }
}