<?php

namespace App\Enums;

enum FinanceCategoryKind: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Entrada',
            self::Expense => 'Despesa',
            self::Both => 'Ambos',
        };
    }
}
