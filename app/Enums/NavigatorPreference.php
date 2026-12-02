<?php

namespace App\Enums;

enum NavigatorPreference: string
{
    case Waze = 'waze';
    case Google = 'google';

    public function label(): string
    {
        return match ($this) {
            self::Waze => 'Waze',
            self::Google => 'Google Maps',
        };
    }
}
