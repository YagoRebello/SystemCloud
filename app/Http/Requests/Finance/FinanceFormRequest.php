<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;

abstract class FinanceFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'Informe um número válido em :attribute.',
            'numeric' => 'Informe um número válido em :attribute.',
            'min.numeric' => 'O campo :attribute deve ser no mínimo :min.',
            'min.integer' => 'O campo :attribute deve ser no mínimo :min.',
            'max.numeric' => 'O campo :attribute deve ser no máximo :max.',
            'max.integer' => 'O campo :attribute deve ser no máximo :max.',
            'max.string' => 'O campo :attribute deve ter no máximo :max caracteres.',
            'date' => 'Informe uma data válida em :attribute.',
            'after_or_equal' => 'O campo :attribute deve ser igual ou posterior a :date.',
            'exists' => 'O :attribute selecionado é inválido.',
            'enum' => 'O :attribute selecionado é inválido.',
            'in' => 'O :attribute selecionado é inválido.',
            'boolean' => 'O campo :attribute é inválido.',
            'different' => 'Os campos :attribute e :other devem ser diferentes.',
            'string' => 'O campo :attribute deve ser um texto.',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'tipo',
            'description' => 'descrição',
            'amount' => 'valor',
            'amount_cents' => 'valor',
            'occurred_on' => 'data',
            'payment_method' => 'forma de pagamento',
            'category_id' => 'categoria',
            'account_id' => 'conta',
            'card_id' => 'cartão',
            'income_source' => 'origem da receita',
            'notes' => 'observações',
            'installments' => 'parcelas',
            'reimbursement_kind' => 'reembolso',
            'reimbursement_expected' => 'valor previsto do reembolso',
            'reimbursement_expected_cents' => 'valor previsto do reembolso',
            'reimbursement_expected_on' => 'previsão de recebimento',
            'reimbursement_notes' => 'observações do reembolso',
            'name' => 'nome',
            'institution' => 'instituição',
            'opening_balance' => 'saldo inicial',
            'opening_balance_cents' => 'saldo inicial',
            'opening_balance_on' => 'data do saldo inicial',
            'is_active' => 'situação',
            'limit' => 'limite',
            'limit_cents' => 'limite',
            'closing_day' => 'dia de fechamento',
            'due_day' => 'dia',
            'payment_account_id' => 'conta de pagamento',
            'kind' => 'tipo',
            'frequency' => 'frequência',
            'starts_on' => 'início',
            'ends_on' => 'fim',
            'monthly_amount' => 'valor mensal',
            'monthly_amount_cents' => 'valor mensal',
            'advance_amount' => 'adiantamento',
            'advance_amount_cents' => 'adiantamento',
            'advance_day' => 'dia do adiantamento',
            'remainder_day' => 'dia do restante',
            'from_account_id' => 'conta de origem',
            'to_account_id' => 'conta de destino',
            'paid_on' => 'data do pagamento',
            'received_on' => 'data do recebimento',
            'purpose' => 'objetivo',
            'target' => 'meta',
            'target_cents' => 'meta',
            'monthly_target' => 'meta mensal',
            'monthly_target_cents' => 'meta mensal',
            'reserve_id' => 'reserva',
        ];
    }
}
