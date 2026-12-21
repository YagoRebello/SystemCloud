<?php

namespace App\Http\Controllers\Finance;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceRecurrenceFrequency;
use App\Enums\FinanceRecurrenceKind;
use App\Http\Requests\Finance\FinanceRecurrenceRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceCard;
use App\Models\FinanceCategory;
use App\Models\FinanceRecurrence;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceRecurrenceController extends FinanceController
{
    public function __construct(
        FinanceBootstrapService $bootstrap,
        FinanceRecurrenceService $recurrences,
        FinanceCalendar $calendar,
    ) {
        parent::__construct($bootstrap, $recurrences, $calendar);
    }

    public function index(Request $request): View
    {
        $user = $this->prepare($request);
        $kind = $request->string('kind')->toString() === 'income'
            ? FinanceRecurrenceKind::Income
            : FinanceRecurrenceKind::Expense;

        return view('finance.recurrences.index', [
            'kind' => $kind,
            'recurrences' => FinanceRecurrence::query()
                ->forUser($user)
                ->with(['category', 'account', 'card'])
                ->where('kind', $kind)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, null);
    }

    public function store(FinanceRecurrenceRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        $recurrence = FinanceRecurrence::query()->create($request->validated() + ['user_id' => $user->id]);

        return redirect()
            ->route('finance.recurrences.index', ['kind' => $recurrence->kind->value])
            ->with('status', 'Recorrência cadastrada.');
    }

    public function edit(Request $request, FinanceRecurrence $recurrence): View
    {
        $this->owned($request, $recurrence);

        return $this->form($request, $recurrence);
    }

    public function update(FinanceRecurrenceRequest $request, FinanceRecurrence $recurrence): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $recurrence);
        $recurrence->update($request->validated());

        return redirect()
            ->route('finance.recurrences.index', ['kind' => $recurrence->kind->value])
            ->with('status', 'Recorrência atualizada.');
    }

    public function destroy(Request $request, FinanceRecurrence $recurrence): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $recurrence);
        $kind = $recurrence->kind->value;
        $recurrence->delete();

        return redirect()
            ->route('finance.recurrences.index', ['kind' => $kind])
            ->with('status', 'Recorrência removida.');
    }

    private function form(Request $request, ?FinanceRecurrence $recurrence): View
    {
        $user = $this->prepare($request);
        $kind = $recurrence?->kind?->value ?? $request->string('kind')->toString() ?: 'expense';

        return view('finance.recurrences.form', [
            'recurrence' => $recurrence,
            'kind' => $kind,
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'cards' => FinanceCard::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'categories' => FinanceCategory::query()->forUser($user)->orderBy('name')->get(),
            'methods' => FinancePaymentMethod::cases(),
            'sources' => FinanceIncomeSource::cases(),
            'frequencies' => FinanceRecurrenceFrequency::cases(),
        ]);
    }
}
