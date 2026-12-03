<?php

namespace App\Support;

use App\Enums\VisitStatus;
use App\Models\Customer;
use App\Models\Visit;

class VisitReportRow
{
    public const REPORT_TIMEZONE = 'America/Sao_Paulo';

    public static function visitDate(Visit $visit): string
    {
        return $visit->visited_at->timezone(self::REPORT_TIMEZONE)->format('d/m/Y');
    }

    public static function quemAtende(Customer $customer): string
    {
        return trim((string) $customer->seller_name);
    }

    public static function statusLabel(Visit $visit): string
    {
        return $visit->status instanceof VisitStatus
            ? $visit->status->label()
            : (string) $visit->status;
    }
}