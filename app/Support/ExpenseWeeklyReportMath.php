<?php

namespace App\Support;

class ExpenseWeeklyReportMath
{
    /** @var list<string> */
    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    /** @var list<string> */
    public const DAY_LABELS = ['Seg', 'Terç', 'Quart', 'Quin', 'Sexta', 'Sábado'];

    public static function parseAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $value = self::parseBrazilianNumberString($value);
        }

        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return round((float) $value, 2);
    }

    public static function parseBrazilianNumberString(string $value): ?string
    {
        $cleaned = preg_replace('/[^\d,.-]/', '', trim($value)) ?? '';
        if ($cleaned === '' || $cleaned === '-' || $cleaned === ',' || $cleaned === '.') {
            return null;
        }

        $lastComma = strrpos($cleaned, ',');
        $lastDot = strrpos($cleaned, '.');

        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
            $normalized = str_replace('.', '', $cleaned);
            $normalized = str_replace(',', '.', $normalized);

            return $normalized;
        }

        if ($lastDot !== false && $lastComma === false) {
            return $cleaned;
        }

        if ($lastDot !== false && $lastComma !== false && $lastDot > $lastComma) {
            $normalized = str_replace(',', '', $cleaned);

            return $normalized;
        }

        return preg_replace('/\./', '', $cleaned) ?: $cleaned;
    }

    /**
     * @param  array<string, mixed>  $days
     */
    public static function sumDays(array $days): float
    {
        $total = 0.0;
        foreach (self::DAYS as $day) {
            $amount = self::parseAmount($days[$day] ?? null);
            if ($amount !== null) {
                $total += $amount;
            }
        }

        return round($total, 2);
    }

    /**
     * @param  array{days?: array<string, mixed>}  $line
     */
    public static function lineTotal(array $line): float
    {
        return self::sumDays((array) ($line['days'] ?? []));
    }

    /**
     * @param  array{
     *     main_lines?: list<array{days: array<string, mixed>}>,
     *     vehicle_lines?: list<array{days: array<string, mixed>}>,
     *     rate_by_day?: array<string, mixed>
     * }  $grid
     * @return array{
     *     main_line_totals: list<float>,
     *     vehicle_line_totals: list<float>,
     *     rate_line_total: float,
     *     daily_totals: array<string, float>,
     *     grand_total: float
     * }
     */
    public static function totalsForGrid(array $grid): array
    {
        $dailyTotals = array_fill_keys(self::DAYS, 0.0);
        $mainLineTotals = [];
        $vehicleLineTotals = [];

        foreach ((array) ($grid['main_lines'] ?? []) as $line) {
            $mainLineTotals[] = self::lineTotal($line);
            foreach (self::DAYS as $day) {
                $amount = self::parseAmount($line['days'][$day] ?? null);
                if ($amount !== null) {
                    $dailyTotals[$day] += $amount;
                }
            }
        }

        foreach ((array) ($grid['vehicle_lines'] ?? []) as $line) {
            $vehicleLineTotals[] = self::lineTotal($line);
            foreach (self::DAYS as $day) {
                $amount = self::parseAmount($line['days'][$day] ?? null);
                if ($amount !== null) {
                    $dailyTotals[$day] += $amount;
                }
            }
        }

        $rateTotal = self::sumDays((array) ($grid['rate_by_day'] ?? []));
        foreach (self::DAYS as $day) {
            $amount = self::parseAmount($grid['rate_by_day'][$day] ?? null);
            if ($amount !== null) {
                $dailyTotals[$day] += $amount;
            }
        }

        foreach ($dailyTotals as $day => $value) {
            $dailyTotals[$day] = round($value, 2);
        }

        $grandTotal = round(array_sum($mainLineTotals) + array_sum($vehicleLineTotals) + $rateTotal, 2);

        return [
            'main_line_totals' => $mainLineTotals,
            'vehicle_line_totals' => $vehicleLineTotals,
            'rate_line_total' => $rateTotal,
            'daily_totals' => $dailyTotals,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * @param  array<string, mixed>  $grid
     * @return array<string, mixed>
     */
    public static function normalizeGrid(array $grid): array
    {
        $normalizeDays = function (array $days): array {
            $out = [];
            foreach (self::DAYS as $day) {
                $out[$day] = self::parseAmount($days[$day] ?? null);
            }

            return $out;
        };

        $main = [];
        foreach ((array) ($grid['main_lines'] ?? []) as $line) {
            $main[] = [
                'label' => trim((string) ($line['label'] ?? '')),
                'days' => $normalizeDays((array) ($line['days'] ?? [])),
            ];
        }

        $vehicle = [];
        foreach ((array) ($grid['vehicle_lines'] ?? []) as $line) {
            $vehicle[] = [
                'label' => trim((string) ($line['label'] ?? '')),
                'days' => $normalizeDays((array) ($line['days'] ?? [])),
            ];
        }

        return [
            'main_lines' => $main,
            'vehicle_lines' => $vehicle,
            'km_by_day' => $normalizeDays((array) ($grid['km_by_day'] ?? [])),
            'rate_by_day' => $normalizeDays((array) ($grid['rate_by_day'] ?? [])),
        ];
    }
}