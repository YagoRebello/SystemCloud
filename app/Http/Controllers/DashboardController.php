<?php

namespace App\Http\Controllers;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\Visit;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $total = Customer::query()->count();
        $withLocation = Customer::query()->located()->count();

        return view('dashboard', [
            'totalCustomers' => $total,
            'withLocation' => $withLocation,
            'withoutLocation' => max($total - $withLocation, 0),
            'pendingVisits' => Customer::query()->where('visit_status', VisitStatus::Pending)->count(),
            'visitedCustomers' => Customer::query()->where('visit_status', VisitStatus::Visited)->count(),
            'visitsToday' => Visit::query()->whereDate('visited_at', today())->where('status', VisitStatus::Visited)->count(),
        ]);
    }
}
