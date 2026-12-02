<?php

namespace Tests\Feature;

use App\Services\ExcelImportService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ExcelImportServiceTest extends TestCase
{
    public function test_preserves_leading_zeros_in_formatted_codes(): void
    {
        $path = storage_path('framework/testing/import-codes.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        $sheet = new Spreadsheet;
        $sheet->getActiveSheet()->fromArray([
            ['code', 'trade_name'],
            ['00123', 'Loja Alpha'],
        ]);
        (new Xlsx($sheet))->save($path);

        $service = app(ExcelImportService::class);
        $preview = $service->previewSheet($path, 'Worksheet');
        $rows = $service->mappedRows($path, 'Worksheet', ['code' => 0, 'trade_name' => 1]);

        $this->assertSame('00123', $preview['rows'][0][0] ?? null);
        $this->assertSame('00123', $rows[0]['code'] ?? null);

        @unlink($path);
    }
}