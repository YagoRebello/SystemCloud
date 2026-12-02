<?php

namespace App\Support;

class NavigationLinks
{
    public static function waze(?float $latitude, ?float $longitude, ?string $address = null): ?string
    {
        if ($latitude !== null && $longitude !== null) {
            return sprintf(
                'https://waze.com/ul?ll=%s,%s&navigate=yes',
                self::coord($latitude),
                self::coord($longitude)
            );
        }

        if (filled($address)) {
            return 'https://waze.com/ul?q='.urlencode($address).'&navigate=yes';
        }

        return null;
    }

    public static function google(?float $latitude, ?float $longitude, ?string $address = null): ?string
    {
        if ($latitude !== null && $longitude !== null) {
            return sprintf(
                'https://www.google.com/maps/dir/?api=1&destination=%s,%s',
                self::coord($latitude),
                self::coord($longitude)
            );
        }

        if (filled($address)) {
            return 'https://www.google.com/maps/dir/?api=1&destination='.urlencode($address);
        }

        return null;
    }

    public static function coord(float $value): string
    {
        return rtrim(rtrim(number_format($value, 7, '.', ''), '0'), '.');
    }
}
