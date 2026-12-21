<?php

namespace App\Http\Requests\Finance;

use App\Support\FinanceMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'monthly_target_cents' => FinanceMoney::parseToCents($this->input('monthly_target')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'monthly_target_cents' => ['required', 'integer', 'min:1'],
            'reserve_id' => ['nullable', Rule::exists('finance_reserves', 'id')->where('user_id', $this->user()->id)],
        ];
    }
}
