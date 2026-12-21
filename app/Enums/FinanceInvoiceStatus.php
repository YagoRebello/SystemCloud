<?php

namespace App\Enums;

enum FinanceInvoiceStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',
            self::Closed => 'Fechada',
            self::PartiallyPaid => 'Parcialmente paga',
            self::Paid => 'Paga',
        };
    }
}
