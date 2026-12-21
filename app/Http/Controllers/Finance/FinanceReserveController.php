<?php

namespace App\Http\Controllers\Finance;

use App\Enums\FinanceReserveMovementType;
use App\Http\Requests\Finance\FinanceGoalRequest;
use App\Http\Requests\Finance\FinanceReserveMovementRequest;
use App\Http\Requests\Finance\FinanceReserveRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceGoal;
use App\Models\FinanceReserve;
use App\Services\Finance\FinanceBalanceService;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class FinanceReserveController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceBalanceService $balances,
        private FinanceLedgerService $ledger,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function index(Request $request): View
    {
        $user = $this->prepare($request);
        $reserves = FinanceReserve::query()->forUser($user)->with('movements')->orderBy('name')->get();

        return view('finance.reserves.index', [
            'reserves' => $reserves,
            'balances' => $reserves->mapWithKeys(fn (FinanceReserve $reserve) => [$reserve->id => $this->balances->reserveBalance($reserve)]),
            'goal' => FinanceGoal::query()->forUser($user)->where('is_active', true)->first(),
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'reservedTotal' => $this->balances->reservedTotal($user),
        ]);
    }

    public function store(FinanceReserveRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        FinanceReserve::query()->create($request->validated() + ['user_id' => $user->id]);

        return redirect()->route('finance.reserves.index')->with('status', 'Reserva criada.');
    }

    public function move(FinanceReserveMovementRequest $request, FinanceReserve $reserve): RedirectResponse
    {
        $user = $this->prepare($request);
        $this->owned($request, $reserve);
        $account = FinanceAccount::query()->forUser($user)->findOrFail($request->validated('account_id'));

        try {
            $this->ledger->moveReserve(
                $user,
                $reserve,
                $account,
                FinanceReserveMovementType::from($request->validated('type')),
                (int) $request->validated('amount_cents'),
                $request->validated('occurred_on'),
                $request->validated('notes'),
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('finance.reserves.index')->with('status', 'Movimentação da reserva registrada.');
    }

    public function updateGoal(FinanceGoalRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        $goal = FinanceGoal::query()->forUser($user)->where('is_active', true)->first();
        if ($goal) {
            $goal->update($request->validated());
        } else {
            FinanceGoal::query()->create($request->validated() + ['user_id' => $user->id, 'is_active' => true]);
        }

        return redirect()->route('finance.reserves.index')->with('status', 'Meta atualizada.');
    }
}
