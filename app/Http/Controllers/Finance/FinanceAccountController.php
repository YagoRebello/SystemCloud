<?php

namespace App\Http\Controllers\Finance;

use App\Enums\FinanceAccountType;
use App\Http\Requests\Finance\FinanceAccountRequest;
use App\Http\Requests\Finance\FinanceTransferRequest;
use App\Models\FinanceAccount;
use App\Services\Finance\FinanceBalanceService;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceAccountController extends FinanceController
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
        $accounts = FinanceAccount::query()->forUser($user)->orderBy('name')->get();

        return view('finance.accounts.index', [
            'accounts' => $accounts,
            'balances' => $accounts->mapWithKeys(fn (FinanceAccount $account) => [$account->id => $this->balances->accountBalance($account)]),
            'types' => FinanceAccountType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->prepare($request);

        return view('finance.accounts.form', [
            'account' => null,
            'types' => FinanceAccountType::cases(),
        ]);
    }

    public function store(FinanceAccountRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        FinanceAccount::query()->create($request->safe()->only([
            'name', 'institution', 'type', 'opening_balance_cents', 'opening_balance_on', 'is_active',
        ]) + ['user_id' => $user->id]);

        return redirect()->route('finance.accounts.index')->with('status', 'Conta cadastrada.');
    }

    public function edit(Request $request, FinanceAccount $account): View
    {
        $this->prepare($request);
        $this->owned($request, $account);

        return view('finance.accounts.form', [
            'account' => $account,
            'types' => FinanceAccountType::cases(),
        ]);
    }

    public function update(FinanceAccountRequest $request, FinanceAccount $account): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $account);
        $account->update($request->safe()->only([
            'name', 'institution', 'type', 'opening_balance_cents', 'opening_balance_on', 'is_active',
        ]));

        return redirect()->route('finance.accounts.index')->with('status', 'Conta atualizada.');
    }

    public function destroy(Request $request, FinanceAccount $account): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $account);
        $account->delete();

        return redirect()->route('finance.accounts.index')->with('status', 'Conta removida.');
    }

    public function transfer(FinanceTransferRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        $data = $request->validated();
        $this->ledger->transfer(
            $user,
            (int) $data['from_account_id'],
            (int) $data['to_account_id'],
            (int) $data['amount_cents'],
            $data['occurred_on'],
            $data['description'] ?? null,
            $data['notes'] ?? null,
        );

        return redirect()->route('finance.accounts.index')->with('status', 'Transferência registrada.');
    }
}
