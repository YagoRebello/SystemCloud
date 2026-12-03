<?php

namespace App\Enums;

enum GeocodeRunStatus: string
{
    case Running = 'running';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Em andamento',
            self::Completed => 'Concluído',
            self::Cancelled => 'Cancelado',
            self::Failed => 'Falhou',
        };
    }
}