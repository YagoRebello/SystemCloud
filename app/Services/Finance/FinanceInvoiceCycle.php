<?php

namespace App\Services\Finance;

use App\Models\FinanceCard;
use Carbon\Carbon;

class FinanceInvoiceCycle
{
    public function __construct(private FinanceCalendar $calendar) {}

    public function closingDateForPurchase(FinanceCard $card, Carbon $purchaseDate): Carbon
    {
        $purchase = $purchaseDate->copy()->timezone(FinanceCalendar::TIMEZONE)->startOfDay();
        $closingThisMonth = $this->calendar->clampDay($purchase, $card->closing_day);

        if ($purchase->lte($closingThisMonth)) {
            return $closingThisMonth;
        }

        return $this->calendar->clampDay($purchase->copy()->addMonthNoOverflow(), $card->closing_day);
    }

    public function dueDateForClosing(FinanceCard $card, Carbon $closingDate): Carbon
    {
        $closing = $closingDate->copy()->timezone(FinanceCalendar::TIMEZONE)->startOfDay();

        if ($card->due_day > $card->closing_day) {
            return $this->calendar->clampDay($closing, $card->due_day);
        }

        return $this->calendar->clampDay($closing->copy()->addMonthNoOverflow(), $card->due_day);
    }
}
