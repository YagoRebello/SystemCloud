<?php

namespace App\Support;

class ExpenseMoneyFormat
{
    public static function br(?float $amount): string
    {
        if ($amount === null || abs($amount) < 0.001) {
            return 'R$ -';
        }

        return 'R$ '.number_format($amount, 2, ',', '.');
    }

    /** Totals row in PDF: zero displays as R$ 0,00 */
    public static function brTotal(?float $amount): string
    {
        if ($amount === null) {
            return 'R$ 0,00';
        }

        return 'R$ '.number_format($amount, 2, ',', '.');
    }

    public static function brSigned(?float $amount): string
    {
        if ($amount === null) {
            return 'R$ -';
        }

        $formatted = number_format(abs($amount), 2, ',', '.');

        return 'R$ '.($amount < 0 ? '-' : '').$formatted;
    }

    public static function km(?float $value): string
    {
        if ($value === null || abs($value) < 0.001) {
            return '-';
        }

        return number_format($value, 0, ',', '.');
    }
}