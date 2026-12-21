<?php

namespace App\Enums;

enum FinanceRecurrenceFrequency: string
{
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Mensal',
        };
    }
}
