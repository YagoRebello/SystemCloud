<?php

namespace App\Enums;

enum FinanceTransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';
    case InvoicePayment = 'invoice_payment';
    case ReserveDeposit = 'reserve_deposit';
    case ReserveWithdrawal = 'reserve_withdrawal';
    case Reimbursement = 'reimbursement';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Entrada',
            self::Expense => 'Despesa',
            self::Transfer => 'Transferência',
            self::InvoicePayment => 'Pagamento de fatura',
            self::ReserveDeposit => 'Depósito em reserva',
            self::ReserveWithdrawal => 'Retirada de reserva',
            self::Reimbursement => 'Reembolso',
        };
    }

    public function countsAsPersonalIncome(): bool
    {
        return $this === self::Income;
    }

    public function countsAsPersonalExpense(): bool
    {
        return $this === self::Expense;
    }
}
