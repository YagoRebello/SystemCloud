<?php

namespace App\Http\Requests\Finance;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceRecurrenceFrequency;
use App\Enums\FinanceRecurrenceKind;
use App\Support\FinanceMoney;
use Illuminate\Validation\Rule;

class FinanceRecurrenceRequest extends FinanceFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount_cents' => FinanceMoney::parseToCents($this->input('amount')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'kind' => ['required', Rule::enum(FinanceRecurrenceKind::class)],
            'name' => ['required', 'string', 'max:120'],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'due_day' => ['required', 'integer', 'min:1', 'max:31'],
            'frequency' => ['required', Rule::enum(FinanceRecurrenceFrequency::class)],
            'payment_method' => ['required', Rule::enum(FinancePaymentMethod::class)],
            'category_id' => ['nullable', Rule::exists('finance_categories', 'id')->where('user_id', $userId)],
            'account_id' => [
                Rule::requiredIf(fn () => $this->input('payment_method') !== FinancePaymentMethod::CreditCard->value),
                'nullable',
                Rule::exists('finance_accounts', 'id')->where('user_id', $userId),
            ],
            'card_id' => [
                Rule::requiredIf(fn () => $this->input('payment_method') === FinancePaymentMethod::CreditCard->value),
                'nullable',
                Rule::exists('finance_cards', 'id')->where('user_id', $userId),
            ],
            'income_source' => ['nullable', Rule::enum(FinanceIncomeSource::class)],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'account_id.required' => 'Selecione a conta.',
            'card_id.required' => 'Selecione o cartão.',
            'amount_cents.required' => 'Informe o valor.',
            'amount_cents.min' => 'Informe um valor maior que zero.',
            'name.required' => 'Informe o nome.',
        ]);
    }
}
