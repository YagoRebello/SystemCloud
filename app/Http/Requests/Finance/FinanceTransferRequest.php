<?php

namespace App\Http\Requests\Finance;

use App\Support\FinanceMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount_cents' => FinanceMoney::parseToCents($this->input('amount')),
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'from_account_id' => ['required', Rule::exists('finance_accounts', 'id')->where('user_id', $userId)],
            'to_account_id' => ['required', 'different:from_account_id', Rule::exists('finance_accounts', 'id')->where('user_id', $userId)],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'occurred_on' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
