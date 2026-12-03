<?php

namespace App\Support;

class ExpenseMoneyInput
{
    public static function formatForInput(mixed $amount): string
    {
        $parsed = ExpenseWeeklyReportMath::parseAmount($amount);

        if ($parsed === null) {
            return '';
        }

        return number_format($parsed, 2, ',', '.');
    }
}