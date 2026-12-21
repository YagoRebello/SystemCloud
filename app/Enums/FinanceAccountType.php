<?php

namespace App\Enums;

enum FinanceAccountType: string
{
    case Checking = 'checking';
    case Savings = 'savings';
    case Cash = 'cash';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Checking => 'Conta corrente',
            self::Savings => 'Poupança',
            self::Cash => 'Dinheiro',
            self::Other => 'Outra',
        };
    }
}
