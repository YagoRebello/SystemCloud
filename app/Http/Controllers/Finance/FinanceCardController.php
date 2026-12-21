<?php

namespace App\Http\Controllers\Finance;

use App\Http\Requests\Finance\FinanceCardRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceCard;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceInvoiceService;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceCardController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
        private FinanceInvoiceService $invoices,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function index(Request $request): View
    {
        $user = $this->prepare($request);
        $cards = FinanceCard::query()->forUser($user)->with('invoices')->orderBy('name')->get();
        foreach ($cards as $card) {
            $this->invoices->refreshCardInvoices($card);
        }

        return view('finance.cards.index', [
            'cards' => $cards->fresh('invoices'),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $this->prepare($request);

        return view('finance.cards.form', [
            'card' => null,
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(FinanceCardRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        FinanceCard::query()->create($request->safe()->only([
            'name', 'institution', 'limit_cents', 'closing_day', 'due_day', 'payment_account_id', 'is_active',
        ]) + ['user_id' => $user->id]);

        return redirect()->route('finance.cards.index')->with('status', 'Cartão cadastrado.');
    }

    public function show(Request $request, FinanceCard $card): View
    {
        $this->prepare($request);
        $this->owned($request, $card);
        $this->invoices->refreshCardInvoices($card);

        return view('finance.cards.show', [
            'card' => $card->load(['invoices' => fn ($query) => $query->orderByDesc('closing_date')]),
        ]);
    }

    public function edit(Request $request, FinanceCard $card): View
    {
        $user = $this->prepare($request);
        $this->owned($request, $card);

        return view('finance.cards.form', [
            'card' => $card,
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(FinanceCardRequest $request, FinanceCard $card): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $card);
        $card->update($request->safe()->only([
            'name', 'institution', 'limit_cents', 'closing_day', 'due_day', 'payment_account_id', 'is_active',
        ]));

        return redirect()->route('finance.cards.index')->with('status', 'Cartão atualizado.');
    }

    public function destroy(Request $request, FinanceCard $card): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $card);
        $card->delete();

        return redirect()->route('finance.cards.index')->with('status', 'Cartão removido.');
    }
}
