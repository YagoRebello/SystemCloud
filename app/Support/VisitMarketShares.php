<?php

namespace App\Support;

class VisitMarketShares
{
    /** @var list<string> */
    public const EXHAUST_KEYS = [
        'potential',
        'mastra',
        'tuper',
        'scapex',
        'alpha',
        'ide',
        'aman',
        'pioneiro',
        'others',
    ];

    /** @var list<string> */
    public const CATALYST_KEYS = [
        'potential',
        'mastra',
        'tuper',
        'scapex',
        'others',
    ];

    /** @var array<string, string> */
    public const EXHAUST_LABELS = [
        'potential' => 'POTENCIAL',
        'mastra' => 'MASTRA',
        'tuper' => 'TUPER',
        'scapex' => 'SCAPEX',
        'alpha' => 'ALPHA',
        'ide' => 'ÍDE',
        'aman' => 'AMAN',
        'pioneiro' => 'PIONEIRO',
        'others' => 'OUTROS',
    ];

    /** @var array<string, string> */
    public const CATALYST_LABELS = [
        'potential' => 'POTENCIAL',
        'mastra' => 'MASTRA',
        'tuper' => 'TUPER',
        'scapex' => 'SCAPEX',
        'others' => 'OUTROS',
    ];

    /**
     * @param  array<string, mixed>|null  $input
     * @return array<string, float|null>|null
     */
    public static function normalizeShareInput(?array $input, array $keys): ?array
    {
        if ($input === null) {
            return null;
        }

        $out = [];
        foreach ($keys as $key) {
            $value = $input[$key] ?? null;
            if ($value === '' || $value === null) {
                $out[$key] = null;

                continue;
            }
            $out[$key] = is_numeric($value) ? (float) $value : null;
        }

        return $out;
    }

    public static function shareValue(?array $shares, string $key): ?float
    {
        if ($shares === null || ! array_key_exists($key, $shares)) {
            return null;
        }

        $value = $shares[$key];

        return $value === null ? null : (float) $value;
    }
}