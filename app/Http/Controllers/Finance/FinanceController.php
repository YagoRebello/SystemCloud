<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class FinanceController extends Controller
{
    public function __construct(
        protected FinanceBootstrapService $bootstrap,
        protected FinanceRecurrenceService $recurrences,
        protected FinanceCalendar $calendar,
    ) {}

    protected function prepare(Request $request): User
    {
        $user = $request->user();
        $this->bootstrap->ensureFor($user);
        $today = $this->calendar->today();
        $this->recurrences->generateForMonth($user, (int) $today->year, (int) $today->month);

        return $user;
    }

    protected function owned(Request $request, Model $model): void
    {
        abort_unless((int) $model->getAttribute('user_id') === (int) $request->user()->id, 404);
    }
}
