<?php

namespace App\Enums;

enum RoutePlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Active => 'Em andamento',
            self::Completed => 'Concluída',
        };
    }
}
