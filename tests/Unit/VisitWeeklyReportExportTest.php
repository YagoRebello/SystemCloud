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

    public function test_template_path_falls_back_to_resources_when_storage_copy_missing(): void
    {
        $export = new VisitWeeklyReportExport;
        $storagePath = storage_path('app/templates/MODELO_RELATORIO_VISITAS.xlsx');
        $resourcePath = resource_path('templates/MODELO_RELATORIO_VISITAS.xlsx');

        $this->assertFileExists($resourcePath);

        $backup = null;
        if (is_readable($storagePath)) {
            $backup = $storagePath.'.test-bak';
            rename($storagePath, $backup);
        }

        try {
            $this->assertSame($resourcePath, $export->templatePath());
        } finally {
            if ($backup !== null) {
                rename($backup, $storagePath);
            }
        }
    }
}