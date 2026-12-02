<?php

namespace App\Support;

use App\Models\Customer;

class SaoPauloZone
{
    /** @var list<string> */
    public const STANDARD_ZONES = [
        'Centro',
        'Zona Norte',
        'Zona Sul',
        'Zona Leste',
        'Zona Oeste',
        'Grande São Paulo',
    ];

    public static function standardZones(): array
    {
        return self::STANDARD_ZONES;
    }

    public static function zoneForCep(?string $cep): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $cep);
        if (strlen($digits) < 5) {
            return null;
        }

        $prefix = (int) substr($digits, 0, 5);

        if ($prefix >= 1000 && $prefix <= 1599) {
            return 'Centro';
        }

        if ($prefix >= 2000 && $prefix <= 2999) {
            return 'Zona Norte';
        }

        if (($prefix >= 3000 && $prefix <= 3999) || ($prefix >= 8000 && $prefix <= 8499)) {
            return 'Zona Leste';
        }

        if ($prefix >= 4000 && $prefix <= 4999) {
            return 'Zona Sul';
        }

        if ($prefix >= 5000 && $prefix <= 5999) {
            return 'Zona Oeste';
        }

        if ($prefix >= 6000 && $prefix <= 9999) {
            return 'Grande São Paulo';
        }

        return null;
    }

    public static function normalizeZoneLabel(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $upper = mb_strtoupper($value);

        foreach (self::STANDARD_ZONES as $zone) {
            if (mb_strtoupper($zone) === $upper) {
                return $zone;
            }
        }

        if (str_contains($upper, 'NORTE') || $upper === 'ZN') {
            return 'Zona Norte';
        }
        if (str_contains($upper, 'SUL') || $upper === 'ZS') {
            return 'Zona Sul';
        }
        if (str_contains($upper, 'LESTE') || $upper === 'ZL') {
            return 'Zona Leste';
        }
        if (str_contains($upper, 'OESTE') || $upper === 'ZO') {
            return 'Zona Oeste';
        }
        if (str_contains($upper, 'CENTRO')) {
            return 'Centro';
        }
        if (str_contains($upper, 'GRANDE') || str_contains($upper, 'ABC') || str_contains($upper, 'REGIAO METROPOLITANA')) {
            return 'Grande São Paulo';
        }

        return $value;
    }

    public static function zoneForCustomer(Customer $customer): ?string
    {
        if (filled($customer->region)) {
            $fromRegion = self::normalizeZoneLabel($customer->region);
            if ($fromRegion !== null) {
                return $fromRegion;
            }
        }

        $city = mb_strtoupper(trim((string) $customer->city));
        $isCapital = in_array($city, ['SAO PAULO', 'SÃO PAULO', 'SP'], true);

        if ($city !== '' && ! $isCapital) {
            if (self::zoneForCep($customer->zip_code) === 'Grande São Paulo') {
                return 'Grande São Paulo';
            }

            return 'Grande São Paulo';
        }

        return self::zoneForCep($customer->zip_code);
    }

    public static function customerMatchesZone(Customer $customer, string $zoneFilter): bool
    {
        $wanted = self::normalizeZoneLabel($zoneFilter);
        if ($wanted === null) {
            return true;
        }

        $inferred = self::zoneForCustomer($customer);

        return $inferred === $wanted
            || self::normalizeZoneLabel($customer->region) === $wanted
            || mb_strtoupper((string) $customer->region) === mb_strtoupper($zoneFilter);
    }
}