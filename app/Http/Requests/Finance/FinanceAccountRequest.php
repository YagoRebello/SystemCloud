<?php

namespace App\Http\Requests\Finance;

use App\Enums\FinanceAccountType;
use App\Support\FinanceMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'opening_balance_cents' => FinanceMoney::parseToCents($this->input('opening_balance')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'institution' => ['nullable', 'string', 'max:120'],
            'type' => ['required', Rule::enum(FinanceAccountType::class)],
            'opening_balance_cents' => ['required', 'integer'],
            'opening_balance_on' => ['required', 'date'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
