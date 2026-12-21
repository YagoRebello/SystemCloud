<?php

namespace App\Enums;

enum FinancePaymentMethod: string
{
    case CreditCard = 'credit_card';
    case DebitCard = 'debit_card';
    case Pix = 'pix';
    case Cash = 'cash';
    case Boleto = 'boleto';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::CreditCard => 'Cartão de crédito',
            self::DebitCard => 'Cartão de débito',
            self::Pix => 'PIX',
            self::Cash => 'Dinheiro',
            self::Boleto => 'Boleto',
            self::Transfer => 'Transferência bancária',
        };
    }

    public function usesCreditCard(): bool
    {
        return $this === self::CreditCard;
    }
}
