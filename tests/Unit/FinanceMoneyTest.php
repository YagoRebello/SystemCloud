<?php

namespace Tests\Unit;

use App\Support\FinanceMoney;
use PHPUnit\Framework\TestCase;

class FinanceMoneyTest extends TestCase
{
    public function test_parses_brazilian_amounts_into_cents(): void
    {
        $this->assertSame(123456, FinanceMoney::parseToCents('1.234,56'));
        $this->assertSame(120000, FinanceMoney::parseToCents('R$ 1.200,00'));
        $this->assertSame(50, FinanceMoney::parseToCents('0,50'));
        $this->assertSame('R$ 1.234,56', FinanceMoney::br(123456));
    }
}
