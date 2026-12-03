<?php

namespace App\Support;

use Carbon\Carbon;

class VisitWeekRange
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function currentWeekInSaoPaulo(): array
    {
        $now = Carbon::now('America/Sao_Paulo');

        return [
            $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            $now->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
        ];
    }
}