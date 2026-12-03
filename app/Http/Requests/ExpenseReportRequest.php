<?php

namespace App\Http\Requests;

use App\Support\ExpenseWeeklyReportMath;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExpenseReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $grid = (array) $this->input('grid', []);

        $this->merge([
            'grid' => ExpenseWeeklyReportMath::normalizeGrid($grid),
            'initial_advance' => ExpenseWeeklyReportMath::parseAmount($this->input('initial_advance')) ?? 0,
            'advance_b' => ExpenseWeeklyReportMath::parseAmount($this->input('advance_b')),
            'rate_per_km' => ExpenseWeeklyReportMath::parseAmount($this->input('rate_per_km')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'collaborator' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'job_title' => ['required', 'string', 'max:255'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'initial_advance' => ['required', 'numeric', 'min:0'],
            'advance_b' => ['nullable', 'numeric', 'min:0'],
            'car' => ['nullable', 'string', 'max:255'],
            'license_plate' => ['nullable', 'string', 'max:32'],
            'rate_per_km' => ['nullable', 'numeric', 'min:0'],
            'expense_reason' => ['nullable', 'string', 'max:5000'],
            'grid' => ['required', 'array'],
            'grid.main_lines' => ['required', 'array', 'size:7'],
            'grid.main_lines.*.label' => ['nullable', 'string', 'max:255'],
            'grid.main_lines.*.days' => ['required', 'array'],
            'grid.vehicle_lines' => ['required', 'array', 'size:4'],
            'grid.vehicle_lines.*.label' => ['nullable', 'string', 'max:255'],
            'grid.vehicle_lines.*.days' => ['required', 'array'],
            'grid.km_by_day' => ['required', 'array'],
            'grid.rate_by_day' => ['required', 'array'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $from = Carbon::parse($this->input('period_from'));
            $to = Carbon::parse($this->input('period_to'));

            if (! $from->isMonday()) {
                $validator->errors()->add('period_from', 'A data inicial deve ser uma segunda-feira.');
            }

            if (! $to->isSaturday()) {
                $validator->errors()->add('period_to', 'A data final deve ser um sábado.');
            }

            if ($from->diffInDays($to) !== 5) {
                $validator->errors()->add('period_to', 'O período deve ser exatamente de segunda a sábado (6 dias).');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function reportAttributes(): array
    {
        $grid = $this->validated('grid');
        $totals = ExpenseWeeklyReportMath::totalsForGrid($grid);
        $difference = ExpenseWeeklyReportMath::difference(
            $totals['grand_total'],
            (float) $this->validated('initial_advance'),
            $this->validated('advance_b') !== null ? (float) $this->validated('advance_b') : null,
        );

        return [
            'collaborator' => $this->validated('collaborator'),
            'company' => $this->validated('company'),
            'job_title' => $this->validated('job_title'),
            'period_from' => $this->validated('period_from'),
            'period_to' => $this->validated('period_to'),
            'initial_advance' => $this->validated('initial_advance'),
            'advance_b' => $this->validated('advance_b'),
            'car' => $this->validated('car'),
            'license_plate' => $this->validated('license_plate'),
            'rate_per_km' => $this->validated('rate_per_km'),
            'expense_reason' => $this->validated('expense_reason'),
            'grid' => $grid,
            'computed_totals' => array_merge($totals, ['difference' => $difference]),
        ];
    }
}