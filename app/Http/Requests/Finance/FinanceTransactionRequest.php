<?php

namespace App\Http\Requests\Finance;

use App\Enums\FinanceIncomeSource;
use App\Enums\FinancePaymentMethod;
use App\Enums\FinanceReimbursementKind;
use App\Enums\FinanceTransactionType;
use App\Support\FinanceMoney;
use Illuminate\Validation\Rule;

class FinanceTransactionRequest extends FinanceFormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount_cents' => FinanceMoney::parseToCents($this->input('amount')),
            'reimbursement_expected_cents' => FinanceMoney::parseToCents($this->input('reimbursement_expected')),
        ]);
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'type' => ['required', Rule::in([FinanceTransactionType::Income->value, FinanceTransactionType::Expense->value])],
            'description' => ['required', 'string', 'max:180'],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'occurred_on' => ['required', 'date'],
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
            'notes' => ['nullable', 'string', 'max:2000'],
            'installments' => ['nullable', 'integer', 'min:1', 'max:48'],
            'reimbursement_kind' => ['nullable', Rule::enum(FinanceReimbursementKind::class)],
            'reimbursement_expected_cents' => ['nullable', 'integer', 'min:0'],
            'reimbursement_expected_on' => ['nullable', 'date'],
            'reimbursement_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'account_id.required' => 'Selecione a conta.',
            'card_id.required' => 'Selecione o cartão.',
            'amount_cents.required' => 'Informe o valor.',
            'amount_cents.min' => 'Informe um valor maior que zero.',
            'description.required' => 'Informe a descrição.',
            'occurred_on.required' => 'Informe a data.',
        ]);
    }
}
