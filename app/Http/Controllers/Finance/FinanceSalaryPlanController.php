<?php

namespace App\Http\Controllers\Finance;

use App\Http\Requests\Finance\FinanceSalaryPlanRequest;
use App\Models\FinanceAccount;
use App\Models\FinanceCategory;
use App\Models\FinanceSalaryPlan;
use App\Services\Finance\FinanceBootstrapService;
use App\Services\Finance\FinanceCalendar;
use App\Services\Finance\FinanceRecurrenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceSalaryPlanController extends FinanceController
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

        return view('finance.salary.index', [
            'plans' => FinanceSalaryPlan::query()->forUser($user)->with('parts')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, null);
    }

    public function store(FinanceSalaryPlanRequest $request): RedirectResponse
    {
        $user = $this->prepare($request);
        $this->persist($user->id, $request, null);

        return redirect()->route('finance.salary.index')->with('status', 'Planejamento salarial salvo.');
    }

    public function edit(Request $request, FinanceSalaryPlan $salary): View
    {
        $this->owned($request, $salary);

        return $this->form($request, $salary->load('parts'));
    }

    public function update(FinanceSalaryPlanRequest $request, FinanceSalaryPlan $salary): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $salary);
        $this->persist($salary->user_id, $request, $salary);

        return redirect()->route('finance.salary.index')->with('status', 'Planejamento salarial atualizado.');
    }

    public function destroy(Request $request, FinanceSalaryPlan $salary): RedirectResponse
    {
        $this->prepare($request);
        $this->owned($request, $salary);
        $salary->delete();

        return redirect()->route('finance.salary.index')->with('status', 'Planejamento salarial removido.');
    }

    private function persist(int $userId, FinanceSalaryPlanRequest $request, ?FinanceSalaryPlan $plan): void
    {
        DB::transaction(function () use ($userId, $request, $plan): void {
            $data = $request->validated();
            $attributes = [
                'user_id' => $userId,
                'name' => $data['name'],
                'monthly_amount_cents' => $data['monthly_amount_cents'],
                'account_id' => $data['account_id'],
                'category_id' => $data['category_id'] ?? null,
                'is_active' => $data['is_active'],
            ];

            $plan = $plan ? tap($plan)->update($attributes) : FinanceSalaryPlan::query()->create($attributes);
            $advance = $plan->parts()->where('is_remainder', false)->first();
            $remainder = $plan->parts()->where('is_remainder', true)->first();

            if (! empty($data['advance_amount_cents']) && ! empty($data['advance_day'])) {
                $advanceAttributes = [
                    'day' => $data['advance_day'],
                    'amount_cents' => $data['advance_amount_cents'],
                    'is_remainder' => false,
                    'label' => 'Adiantamento',
                ];
                $advance ? $advance->update($advanceAttributes) : $plan->parts()->create($advanceAttributes);
            } elseif ($advance) {
                $advance->delete();
            }

            $remainderAttributes = [
                'day' => $data['remainder_day'],
                'amount_cents' => null,
                'is_remainder' => true,
                'label' => 'Salário',
            ];
            $remainder ? $remainder->update($remainderAttributes) : $plan->parts()->create($remainderAttributes);
        });
    }

    private function form(Request $request, ?FinanceSalaryPlan $plan): View
    {
        $user = $this->prepare($request);

        return view('finance.salary.form', [
            'plan' => $plan,
            'accounts' => FinanceAccount::query()->forUser($user)->where('is_active', true)->orderBy('name')->get(),
            'categories' => FinanceCategory::query()->forUser($user)->orderBy('name')->get(),
        ]);
    }
}
