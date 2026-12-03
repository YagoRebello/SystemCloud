<?php

namespace App\Enums;

enum GeocodeStatus: string
{
    case Pending = 'pending';
    case Located = 'located';
    case Failed = 'failed';
    case Insufficient = 'insufficient';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Located => 'Localizado',
            self::Failed => 'Não encontrado',
            self::Insufficient => 'Endereço insuficiente',
        };
    }
}