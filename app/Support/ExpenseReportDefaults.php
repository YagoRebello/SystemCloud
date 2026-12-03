<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;

class ExpenseReportDefaults
{
    public const COMPANY = 'Mastra';

    public const JOB_TITLE = 'Promotor de Vendas';

    public const INITIAL_ADVANCE = 600.0;

    /**
     * @return array{0: string, 1: string}
     */
    public static function currentWeekMonSat(): array
    {
        $mon = Carbon::now('America/Sao_Paulo')->startOfWeek(Carbon::MONDAY);

        return [
            $mon->toDateString(),
            $mon->copy()->addDays(5)->toDateString(),
        ];
    }

    /**
     * @return array<string, string|null>
     */
    public static function headerForUser(User $user): array
    {
        [$from, $to] = self::currentWeekMonSat();

        return [
            'collaborator' => $user->name,
            'company' => self::COMPANY,
            'job_title' => self::JOB_TITLE,
            'period_from' => $from,
            'period_to' => $to,
            'initial_advance' => (string) self::INITIAL_ADVANCE,
        ];
    }

    /**
     * @return array{
     *     main_lines: list<array{label: string, days: array<string, float|null>}>,
     *     vehicle_lines: list<array{label: string, days: array<string, float|null>}>,
     *     km_by_day: array<string, float|null>,
     *     rate_by_day: array<string, float|null>
     * }
     */
    public static function emptyGrid(): array
    {
        $emptyDays = array_fill_keys(ExpenseWeeklyReportMath::DAYS, null);

        $main = [
            ['label' => 'Alimentação', 'days' => $emptyDays],
            ['label' => 'Gasolina', 'days' => $emptyDays],
        ];
        for ($i = 0; $i < 5; $i++) {
            $main[] = ['label' => '', 'days' => $emptyDays];
        }

        $vehicle = [
            ['label' => 'Serviços do veículo', 'days' => $emptyDays],
        ];
        for ($i = 0; $i < 3; $i++) {
            $vehicle[] = ['label' => '', 'days' => $emptyDays];
        }

        return [
            'main_lines' => $main,
            'vehicle_lines' => $vehicle,
            'km_by_day' => $emptyDays,
            'rate_by_day' => $emptyDays,
        ];
    }

    /**
     * @return array<string, \Carbon\Carbon>
     */
    public static function dayDatesForPeriod(string $periodFrom): array
    {
        $start = Carbon::parse($periodFrom, 'America/Sao_Paulo')->startOfDay();
        $dates = [];
        foreach (ExpenseWeeklyReportMath::DAYS as $index => $day) {
            $dates[$day] = $start->copy()->addDays($index);
        }

        return $dates;
    }
}