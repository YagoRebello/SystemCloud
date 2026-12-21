<?php

namespace App\Http\Controllers\Finance;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceReimbursementKind;
use App\Enums\FinanceTransactionType;
use App\Http\Requests\Finance\FinanceTransactionRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceCard;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceLedgerService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class FinanceTransactionController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceLedgerService $ledger,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function index(Request $request): View
    {
        $user = $this->prepare($request);
        $sort = $request->string('sort')->toString() === 'amount' ? 'amount_cents' : 'occurred_on';
        $direction = $request->string('direction')->toString() === 'asc' ? 'asc' : 'desc';

        $transactions = FinanceTransaction::query()
            ->forUser($user)
            ->with(['category', 'account', 'card'])
            ->when($request->filled('q'), fn ($query) => $query->where('description', 'like', '%'.$request->string('q').'%'))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('occurred_on', '>=', $request->string('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('occurred_on', '<=', $request->string('to')))
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('finance.transactions.index', [
            'transactions' => $transactions,
            'types' => FinanceTransactionType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, null);
    }

    public function store(FinanceTransactionRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);

        try {
            $this->ledger->createTransaction($user, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('finance.transactions.index')->with('status', 'Movimentação registrada.');
    }

    public function show(Request $request, FinanceTransaction $transaction): View
    {
        $this->prepare($request);
        $this->owned($request, $transaction);

        return view('finance.transactions.show', [
            'transaction' => $transaction->load(['category', 'account', 'card', 'invoice', 'reimbursement']),
        ]);
    }

    public function edit(Request $request, FinanceTransaction $transaction): View
    {
        $this->owned($request, $transaction);

        return $this->form($request, $transaction);
    }

    public function update(FinanceTransactionRequest $request, FinanceTransaction $transaction): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $transaction);

        try {
            $this->ledger->updateTransaction($transaction, $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('finance.transactions.index')->with('status', 'Movimentação atualizada.');
    }

    public function destroy(Request $request, FinanceTransaction $transaction): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $transaction);

        try {
            $this->ledger->deleteTransaction($transaction);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect()->route('finance.transactions.index')->with('status', 'Movimentação excluída.');
    }

    private function form(Request $request, ?FinanceTransaction $transaction): View
    {
        $user = $this->prepare($request);

        return view('finance.transactions.form', [
            'transaction' => $transaction,
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'cards' => FinanceCard::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'categories' => FinanceCategory::query()->forUser($user)->orderBy('name')->get(),
            'methods' => FinancePaymentMethod::cases(),
            'sources' => FinanceIncomeSource::cases(),
            'reimbursementKinds' => FinanceReimbursementKind::cases(),
        ]);
    }
}
