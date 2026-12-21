<?php

namespace App\Enums;

enum FinanceReimbursementKind: string
{
    case Full = 'full';
    case Partial = 'partial';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Integral',
            self::Partial => 'Parcial',
            self::None => 'Inexistente',
        };
    }
}
