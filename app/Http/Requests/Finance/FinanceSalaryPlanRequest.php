<?php

namespace App\Http\Requests\Finance;

use App\Support\FinanceMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceSalaryPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'monthly_amount_cents' => FinanceMoney::parseToCents($this->input('monthly_amount')),
            'advance_amount_cents' => FinanceMoney::parseToCents($this->input('advance_amount')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'monthly_amount_cents' => ['required', 'integer', 'min:1'],
            'account_id' => ['required', Rule::exists('finance_accounts', 'id')->where('user_id', $userId)],
            'category_id' => ['nullable', Rule::exists('finance_categories', 'id')->where('user_id', $userId)],
            'advance_amount_cents' => ['nullable', 'integer', 'min:0'],
            'advance_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'remainder_day' => ['required', 'integer', 'min:1', 'max:31'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
