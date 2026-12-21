<?php

namespace App\Enums;

enum FinanceReimbursementStatus: string
{
    case Pending = 'pending';
    case Partial = 'partial';
    case Received = 'received';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Partial => 'Parcialmente recebido',
            self::Received => 'Reembolsado',
        };
    }
}
