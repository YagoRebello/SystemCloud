<?php

namespace App\Support;

class Geo
{
    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public static function formatKm(float $km): string
    {
        if ($km < 1) {
            return number_format($km * 1000, 0, ',', '.').' m';
        }

        return number_format($km, 1, ',', '.').' km';
    }

    public static function formatMeters(?int $meters): ?string
    {
        if ($meters === null) {
            return null;
        }

        if ($meters < 1000) {
            return $meters.' m';
        }

        return number_format($meters / 1000, 1, ',', '.').' km';
    }

    public static function formatDuration(?int $seconds): ?string
    {
        if ($seconds === null) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return $hours.' h '.$minutes.' min';
        }

        return max($minutes, 1).' min';
    }
}
