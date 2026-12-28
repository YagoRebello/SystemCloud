<?php

namespace App\Http\Requests\Finance;

use App\Support\FinanceMoney;

class FinanceReserveRequest extends FinanceFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'target_cents' => FinanceMoney::parseToCents($this->input('target')),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'purpose' => ['nullable', 'string', 'max:180'],
            'target_cents' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
