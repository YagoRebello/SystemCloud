<?php

namespace App\Http\Requests\Finance;

use App\Support\FinanceMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceInvoicePaymentRequest extends FormRequest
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
        return [
            'account_id' => ['required', Rule::exists('finance_accounts', 'id')->where('user_id', $this->user()->id)],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'paid_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
