<?php

namespace App\Enums;

enum FinanceReserveMovementType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Depósito',
            self::Withdrawal => 'Retirada',
        };
    }
}
