<?php

namespace App\Http\Controllers\Finance;

use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceDashboardService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceDashboardController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceDashboardService $dashboard,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function __invoke(Request $request): View
    {
        $user = $this->prepare($request);
        $today = $this->calendar->today();
        $year = (int) $request->integer('year', $today->year);
        $month = (int) $request->integer('month', $today->month);
        $month = min(12, max(1, $month));

        return view('finance.dashboard', $this->dashboard->build($user, $year, $month));
    }
}
