<?php

namespace App\Http\Requests\Finance;

use App\Support\FinanceMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'limit_cents' => FinanceMoney::parseToCents($this->input('limit')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'institution' => ['nullable', 'string', 'max:120'],
            'limit_cents' => ['required', 'integer', 'min:0'],
            'closing_day' => ['required', 'integer', 'min:1', 'max:31'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'payment_account_id' => [
                'nullable',
                Rule::exists('finance_accounts', 'id')->where('user_id', $this->user()->id),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
