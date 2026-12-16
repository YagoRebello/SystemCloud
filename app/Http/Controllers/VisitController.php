<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitCommentRequest;
use App\Http\Requests\VisitRequest;
use App\Models\Customer;
use App\Models\Visit;
use App\Services\VisitWeeklyReportExport;
use App\Support\VisitCustomerFields;
use App\Support\VisitMarketShares;
use App\Support\VisitReportRow;
use App\Support\VisitWeekRange;
use Illuminate\Database\Eloquent\Builder;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitController extends Controller
{
    private const INDEX_PER_PAGE = 20;

    public function __construct(private VisitWeeklyReportExport $weeklyExport)
    {
    }

    public function index(Request $request): View
    {
        $filters = $this->visitIndexFiltersFromQuery($request->query());
        $visits = $this->visitIndexQuery($filters)
            ->paginate(self::INDEX_PER_PAGE)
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

        $visit = null;

        DB::transaction(function () use ($request, $customer, &$visit) {
            $customer->update(array_merge(
                $request->customerAttributes(),
                ['visit_status' => $request->enum('status', \App\Enums\VisitStatus::class)],
            ));

            $visit = Visit::query()->create([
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

        return $this->redirectToVisitsIndexAfterChange($request, $visit, 'Visita registrada.');
    }

    public function show(Request $request, Visit $visit): View
    {
        $visit->load('customer');

        return view('visits.show', [
            'visit' => $visit,
            'canComment' => $request->user()->isMember(),
            'canEdit' => $request->user()->isAdmin(),
        ]);
    }

    public function comment(VisitCommentRequest $request, Visit $visit): RedirectResponse
    {
        $stamp = now()->timezone(VisitReportRow::REPORT_TIMEZONE)->format('d/m/Y H:i');
        $line = sprintf("\n\n[%s - %s] %s", $stamp, $request->user()->name, $request->validated('comment'));

        $visit->update([
            'notes' => trim((string) $visit->notes).$line,
        ]);

        return redirect()
            ->route('visits.show', $visit)
            ->with('status', 'Comentário adicionado.');
    }

    public function edit(Request $request, Visit $visit): View
    {
        return view('visits.edit', [
            'visit' => $visit->load('customer'),
            'visitStatuses' => \App\Enums\VisitStatus::cases(),
            'selectedCustomerId' => $visit->customer_id,
            'prefillCustomer' => $visit->customer,
            'selectedStatus' => $visit->status->value,
            'listFilters' => $this->visitIndexFiltersFromQuery($request->query()),
        ]);
    }

    public function update(VisitRequest $request, Visit $visit): RedirectResponse
    {
        abort_unless($visit->user_id === null || $visit->user_id === $request->user()->id, 403);

        $customer = Customer::query()->findOrFail($request->integer('customer_id'));

        DB::transaction(function () use ($request, $visit, $customer) {
            $customer->update(array_merge(
                $request->customerAttributes(),
                ['visit_status' => $request->enum('status', \App\Enums\VisitStatus::class)],
            ));

            $visit->update([
                'customer_id' => $customer->id,
                'user_id' => $visit->user_id ?? $request->user()->id,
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

        $visit->refresh();

        return $this->redirectToVisitsIndexAfterChange($request, $visit, 'Visita atualizada.');
    }

    public function destroy(Request $request, Visit $visit): RedirectResponse
    {
        abort_unless($visit->user_id === $request->user()->id, 403);

        $visit->delete();

        return $this->redirectToVisitsIndexAfterChange($request, null, 'Visita excluída.');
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
            ->where('visited_at', '>=', $from)
            ->where('visited_at', '<=', $to)
            ->orderBy('visited_at')
            ->pluck('id')
            ->values();

        return response()->json(['ids' => $ids]);
    }

    public function exportExcel(Request $request): StreamedResponse|JsonResponse
    {
        try {
            [$from, $to, $visits] = $this->resolvedExportVisits($request);

            return $this->weeklyExport->download($request->user(), $from, $to, $visits);
        } catch (RuntimeException $exception) {
            return $this->exportFailureResponse($request, $exception);
        }
    }

    public function exportPdf(Request $request): mixed
    {
        try {
            [$from, $to, $visits] = $this->resolvedExportVisits($request);
        } catch (RuntimeException $exception) {
            return $this->exportFailureResponse($request, $exception);
        }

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

    private function exportFailureResponse(Request $request, RuntimeException $exception): JsonResponse
    {
        report($exception);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['message' => $exception->getMessage()], 500);
        }

        throw $exception;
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
            ->whereIn('id', $requestedIds)
            ->orderBy('visited_at')
            ->get();

        if ($visits->count() !== $requestedIds->count()) {
            throw ValidationException::withMessages([
                'visit_ids' => 'Uma ou mais visitas selecionadas são inválidas.',
            ]);
        }

        return [$from, $to, $visits];
    }

    /**
     * @param  array{from: string, to: string}  $data
     * @return array{0: Carbon, 1: Carbon}
     */
    private function parseExportDateRange(array $data): array
    {
        $from = Carbon::parse($data['from'], VisitReportRow::REPORT_TIMEZONE)->startOfDay();
        $to = Carbon::parse($data['to'], VisitReportRow::REPORT_TIMEZONE)->endOfDay();

        if ($from->diffInDays($to) > 31) {
            throw ValidationException::withMessages([
                'to' => 'O período máximo para exportação é de 31 dias.',
            ]);
        }

        return [$from, $to];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function visitIndexFiltersFromQuery(array $input): array
    {
        $allowed = ['status', 'from', 'to', 'customer_code', 'customer_id', 'page'];
        $filters = [];

        foreach ($allowed as $key) {
            $value = $input[$key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            if ($key === 'page') {
                $filters[$key] = max(1, (int) $value);

                continue;
            }

            if ($key === 'customer_id') {
                $filters[$key] = (int) $value;

                continue;
            }

            $filters[$key] = is_string($value) ? trim($value) : $value;
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function visitIndexQuery(array $filters): Builder
    {
        $query = Visit::query()->with('customer');

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        $tz = VisitReportRow::REPORT_TIMEZONE;

        if (filled($filters['from'] ?? null)) {
            $from = Carbon::parse((string) $filters['from'], $tz)->startOfDay()->utc();
            $query->where('visited_at', '>=', $from);
        }

        if (filled($filters['to'] ?? null)) {
            $to = Carbon::parse((string) $filters['to'], $tz)->endOfDay()->utc();
            $query->where('visited_at', '<=', $to);
        }

        if (filled($filters['customer_id'] ?? null)) {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (filled($filters['customer_code'] ?? null)) {
            $like = '%'.$filters['customer_code'].'%';
            $query->whereHas('customer', fn (Builder $q) => $q->where('code', 'like', $like));
        }

        return $query->latest('visited_at')->latest('id');
    }

    private function redirectToVisitsIndexAfterChange(Request $request, ?Visit $visit, string $message): RedirectResponse
    {
        $filters = $this->visitIndexFiltersFromQuery((array) $request->input('list', []));

        if ($visit !== null) {
            $filters = $this->sanitizeIndexFiltersForVisit($filters, $visit);
            $filters['page'] = $this->visitIndexPageForVisit($filters, $visit);
            $filters['highlight'] = $visit->id;
        }

        return redirect()->route('visits.index', $filters)->with('status', $message);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function sanitizeIndexFiltersForVisit(array $filters, Visit $visit): array
    {
        $visit->loadMissing('customer');

        unset($filters['page']);

        if (isset($filters['status'])) {
            $visitStatus = $visit->status instanceof \App\Enums\VisitStatus
                ? $visit->status->value
                : (string) $visit->status;

            if ($visitStatus !== (string) $filters['status']) {
                unset($filters['status']);
            }
        }

        if (isset($filters['customer_id']) && (int) $filters['customer_id'] !== (int) $visit->customer_id) {
            unset($filters['customer_id']);
        }

        if (isset($filters['customer_code'])) {
            $code = (string) ($visit->customer?->code ?? '');
            $needle = (string) $filters['customer_code'];

            if ($needle === '' || ! str_contains(mb_strtolower($code), mb_strtolower($needle))) {
                unset($filters['customer_code']);
            }
        }

        $tz = VisitReportRow::REPORT_TIMEZONE;
        $visitedLocal = $visit->visited_at->copy()->timezone($tz);

        if (isset($filters['from']) || isset($filters['to'])) {
            $inRange = true;

            if (isset($filters['from'])) {
                $from = Carbon::parse((string) $filters['from'], $tz)->startOfDay();
                if ($visitedLocal->lt($from)) {
                    $inRange = false;
                }
            }

            if (isset($filters['to'])) {
                $to = Carbon::parse((string) $filters['to'], $tz)->endOfDay();
                if ($visitedLocal->gt($to)) {
                    $inRange = false;
                }
            }

            if (! $inRange) {
                unset($filters['from'], $filters['to']);
            }
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function visitIndexPageForVisit(array $filters, Visit $visit): int
    {
        $countNewer = (clone $this->visitIndexQuery($filters))
            ->where(function (Builder $query) use ($visit) {
                $query->where('visited_at', '>', $visit->visited_at)
                    ->orWhere(function (Builder $query) use ($visit) {
                        $query->where('visited_at', $visit->visited_at)
                            ->where('id', '>', $visit->id);
                    });
            })
            ->count();

        return max(1, (int) floor($countNewer / self::INDEX_PER_PAGE) + 1);
    }
}