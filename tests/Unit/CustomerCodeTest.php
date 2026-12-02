<?php

namespace Tests\Unit;

use App\Support\CustomerCode;
use PHPUnit\Framework\TestCase;

class CustomerCodeTest extends TestCase
{
    public function test_kml_and_excel_codes_match(): void
    {
        $this->assertTrue(CustomerCode::matches('000780', '780'));
        $this->assertTrue(CustomerCode::matches('000291', '291'));
        $this->assertSame('780', CustomerCode::normalize('000780'));
    }
}