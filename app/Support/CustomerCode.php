<?php

namespace App\Support;

class CustomerCode
{
    public static function normalize(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }

        $code = trim($code);
        if ($code === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $code)) {
            return ltrim($code, '0') ?: '0';
        }

        return $code;
    }

    public static function matches(?string $left, ?string $right): bool
    {
        $a = self::normalize($left);
        $b = self::normalize($right);

        return $a !== null && $b !== null && $a === $b;
    }
}