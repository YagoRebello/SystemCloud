<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Services\VisitWeeklyReportExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitWeeklyReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_numeric_customer_code_strips_leading_zeros(): void
    {
        $customer = Customer::factory()->make(['code' => '007193']);

        $this->assertSame(7193, VisitWeeklyReportExport::numericCustomerCode($customer));
    }

    public function test_numeric_customer_code_returns_null_for_non_digits(): void
    {
        $customer = Customer::factory()->make(['code' => 'VISIT-001']);

        $this->assertNull(VisitWeeklyReportExport::numericCustomerCode($customer));
    }
}