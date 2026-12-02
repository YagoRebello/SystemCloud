<?php

namespace Tests\Feature;

use App\Services\ColumnMapper;
use App\Services\ExcelImportService;
use Tests\TestCase;

class PromotorWorkbookImportTest extends TestCase
{
    public function test_clientes_sheet_maps_expected_columns(): void
    {
        $path = storage_path('app/imports/relatorio-promotor.xlsx');
        if (! is_file($path)) {
            $this->markTestSkipped('Arquivo de exemplo não está em storage/app/imports.');
        }

        $excel = app(ExcelImportService::class);
        $sheet = $excel->defaultClientesSheet($path);
        $this->assertNotNull($sheet);

        $preview = $excel->previewSheet($path, $sheet, 3);
        $mapping = ColumnMapper::guess($preview['headers']);

        $this->assertSame(0, $mapping['code']);
        $this->assertSame(2, $mapping['legal_name']);
        $this->assertSame(3, $mapping['trade_name']);
        $this->assertSame(15, $mapping['seller_code']);
        $this->assertSame(16, $mapping['status']);
        $this->assertGreaterThan(2000, $preview['total']);

        $rows = $excel->enrichFromWorkbook($path, $excel->mappedRows($path, $sheet, $mapping));
        $this->assertNotEmpty($rows);
        $this->assertSame('291', $rows[0]['code']);
        $this->assertStringContainsString('AVL SOUTH AMERICA', (string) $rows[0]['legal_name']);

        $withSeller = collect($rows)->first(fn (array $row) => ($row['seller_code'] ?? null) === '920');
        $this->assertNotNull($withSeller);
        $this->assertSame('JOÃO', $withSeller['seller_name'] ?? null);

        $activeRow = collect($rows)->first(fn (array $row) => ($row['status'] ?? null) === 'ATIVO');
        $this->assertNotNull($activeRow);
        $inactiveRow = collect($rows)->first(fn (array $row) => ! filled($row['status'] ?? null));
        $this->assertNotNull($inactiveRow);
    }
}