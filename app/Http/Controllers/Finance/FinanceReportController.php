<?php

namespace App\Http\Controllers\Finance;

use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceRecurrenceService;
use App\Services\Finance\FinanceReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class FinanceReportController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceReportService $reports,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function index(Request $request): View
    {
        $user = $this->prepare($request);
        [$from, $to] = $this->range($request);

        return view('finance.reports.index', [
            'report' => $this->reports->build($user, $from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        $user = $this->prepare($request);
        [$from, $to] = $this->range($request);

        return $this->reports->pdf($user, $from, $to);
    }

    public function excel(Request $request): Response
    {
        $user = $this->prepare($request);
        [$from, $to] = $this->range($request);

        return $this->reports->excel($user, $from, $to);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        $today = $this->calendar->today();
        $from = $request->filled('from') ? $this->calendar->date($request->string('from')->toString()) : $today->copy()->startOfMonth();
        $to = $request->filled('to') ? $this->calendar->date($request->string('to')->toString()) : $today->copy()->endOfMonth()->startOfDay();

        return [$from, $to];
    }
}
