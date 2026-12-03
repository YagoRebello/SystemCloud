<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseReportRequest;
use App\Models\ExpenseReport;
use App\Support\ExpenseReportDefaults;
use App\Support\ExpenseWeeklyReportMath;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseReportController extends Controller
{
    public function index(Request $request): View
    {
        $reports = ExpenseReport::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('period_from')
            ->orderByDesc('id')
            ->paginate(20);

        return view('expenses.index', [
            'reports' => $reports,
        ]);
    }

    public function create(Request $request): View
    {
        $defaults = ExpenseReportDefaults::headerForUser($request->user());

        return view('expenses.create', [
            'report' => null,
            'defaults' => $defaults,
            'grid' => ExpenseReportDefaults::emptyGrid(),
            'dayDates' => ExpenseReportDefaults::dayDatesForPeriod($defaults['period_from']),
            'computed' => $this->emptyComputed(),
        ]);
    }

    public function store(ExpenseReportRequest $request): RedirectResponse
    {
        $report = ExpenseReport::query()->create(array_merge(
            $request->reportAttributes(),
            ['user_id' => $request->user()->id],
        ));

        return redirect()
            ->route('expenses.edit', $report)
            ->with('status', 'Relatório de despesas salvo.');
    }

    public function edit(Request $request, ExpenseReport $expense): View
    {
        $this->authorizeReport($request, $expense);

        return view('expenses.edit', [
            'report' => $expense,
            'defaults' => [],
            'grid' => $expense->grid,
            'dayDates' => ExpenseReportDefaults::dayDatesForPeriod($expense->period_from->toDateString()),
            'computed' => $expense->computed_totals ?? [],
        ]);
    }

    public function update(ExpenseReportRequest $request, ExpenseReport $expense): RedirectResponse
    {
        $this->authorizeReport($request, $expense);

        $expense->update($request->reportAttributes());

        return redirect()
            ->route('expenses.edit', $expense)
            ->with('status', 'Relatório atualizado.');
    }

    public function destroy(Request $request, ExpenseReport $expense): RedirectResponse
    {
        $this->authorizeReport($request, $expense);

        $expense->delete();

        return redirect()
            ->route('expenses.index')
            ->with('status', 'Relatório removido.');
    }

    public function pdf(Request $request, ExpenseReport $expense)
    {
        $this->authorizeReport($request, $expense);

        $dayDates = ExpenseReportDefaults::dayDatesForPeriod($expense->period_from->toDateString());

        return Pdf::loadView('expenses.report-pdf', [
            'report' => $expense,
            'dayDates' => $dayDates,
            'computed' => $expense->computed_totals,
            'days' => ExpenseWeeklyReportMath::DAYS,
            'dayLabels' => ExpenseWeeklyReportMath::DAY_LABELS,
        ])
            ->setPaper('a4', 'landscape')
            ->download(sprintf(
                'relatorio-despesas-%s-a-%s.pdf',
                $expense->period_from->format('Y-m-d'),
                $expense->period_to->format('Y-m-d'),
            ));
    }

    private function authorizeReport(Request $request, ExpenseReport $expense): void
    {
        abort_unless($expense->user_id === $request->user()->id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyComputed(): array
    {
        $totals = ExpenseWeeklyReportMath::totalsForGrid(ExpenseReportDefaults::emptyGrid());

        return array_merge($totals, [
            'difference' => ExpenseWeeklyReportMath::difference(
                $totals['grand_total'],
                ExpenseReportDefaults::INITIAL_ADVANCE,
                null,
            ),
        ]);
    }
}