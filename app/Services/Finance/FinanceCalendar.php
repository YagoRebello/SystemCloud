<?php

namespace App\Services\Finance;

use Carbon\Carbon;

class FinanceCalendar
{
    public const TIMEZONE = 'America/Sao_Paulo';

    public function today(): Carbon
    {
        return Carbon::now(self::TIMEZONE)->startOfDay();
    }

    public function date(string $date): Carbon
    {
        return Carbon::parse($date, self::TIMEZONE)->startOfDay();
    }

    public function clampDay(Carbon $month, int $day): Carbon
    {
        $safeDay = min(max($day, 1), $month->daysInMonth);

        return $month->copy()->startOfMonth()->day($safeDay)->startOfDay();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function monthBounds(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1, 0, 0, 0, self::TIMEZONE)->startOfDay();

        return [$start, $start->copy()->endOfMonth()->startOfDay()];
    }
}
