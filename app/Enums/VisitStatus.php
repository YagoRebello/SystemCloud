<?php

namespace App\Enums;

enum VisitStatus: string
{
    case Pending = 'pending';
    case Visited = 'visited';
    case NotVisited = 'not_visited';
    case Closed = 'closed';
    case ReturnLater = 'return_later';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Visited => 'Visitado',
            self::NotVisited => 'Não visitado',
            self::Closed => 'Cliente fechado',
            self::ReturnLater => 'Retornar posteriormente',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Visited => 'emerald',
            self::NotVisited => 'slate',
            self::Closed => 'rose',
            self::ReturnLater => 'sky',
        };
    }
}
