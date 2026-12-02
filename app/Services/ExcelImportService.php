<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Support\CustomerCode;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class ExcelImportService
{
    public function __construct(private XlsxStreamingReader $streaming)
    {
    }

    public function sheetNames(string $path): array
    {
        if ($this->prefersStreaming($path)) {
            return $this->streaming->sheetNames($path);
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        return $reader->listWorksheetNames($path);
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array<string, mixed>>
     */
    public function enrichFromWorkbook(string $path, array $records): array
    {
        if ($records === []) {
            return $records;
        }

        $sellerNames = $this->salesRepDirectory($path);

        foreach ($records as $index => $record) {
            $code = $record['seller_code'] ?? null;
            if ($code === null || $code === '' || $code === '0') {
                continue;
            }

            $normalizedCode = $this->normalizeSellerCode(is_string($code) ? $code : (string) $code);
            $records[$index]['seller_code'] = $normalizedCode;

            if (isset($sellerNames[$normalizedCode])) {
                $records[$index]['seller_name'] = $sellerNames[$normalizedCode];
            }
        }

        return $records;
    }

    /**
     * @return array<string, string>
     */
    public function salesRepDirectory(string $path): array
    {
        if ($this->prefersStreaming($path)) {
            return $this->streaming->scanSalesRepDirectory($path);
        }

        $sheet = $this->streaming->findSalesRepSheetName($path);
        if (! $sheet) {
            return [];
        }

        try {
            $worksheet = $this->worksheet($path, $sheet);
        } catch (RuntimeException) {
            return [];
        }

        $directory = [];
        $highestRow = (int) $worksheet->getHighestDataRow();
        for ($row = 1; $row <= $highestRow; $row++) {
            $code = $this->cellString($worksheet->getCell([1, $row]));
            $name = $this->cellString($worksheet->getCell([2, $row]));
            if ($code === null || $name === null || ! is_numeric($code)) {
                continue;
            }
            $directory[$this->normalizeSellerCode($code)] = $name;
        }

        return $directory;
    }

    public function defaultClientesSheet(string $path): ?string
    {
        if ($this->prefersStreaming($path)) {
            return $this->streaming->findClientesSheetName($path);
        }

        return collect($this->sheetNames($path))
            ->first(fn (string $name) => ColumnMapper::normalize($name) === 'clientes');
    }

  /**
     * @return array{headers: list<string>, rows: list<list<string|null>>, total: int}
     */
    public function previewSheet(string $path, string $sheetName, int $limit = 15): array
    {
        if ($this->prefersStreaming($path)) {
            $sheetPath = $this->streaming->resolveSheetPath($path, $sheetName);
            $scan = $this->streaming->scanSheet($path, $sheetPath);

            return [
                'headers' => $scan['headers'],
                'rows' => array_slice($scan['rows'], 0, $limit),
                'total' => $scan['total'],
            ];
        }

        $worksheet = $this->worksheet($path, $sheetName);
        $highestRow = (int) $worksheet->getHighestDataRow();
        $highestColumn = $worksheet->getHighestDataColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        if ($highestRow < 1) {
            return ['headers' => [], 'rows' => [], 'total' => 0];
        }

        $headers = [];
        for ($col = 1; $col <= $highestColumnIndex; $col++) {
            $headers[] = $this->cellString($worksheet->getCell([$col, 1])) ?? 'Coluna '.$col;
        }

        $rows = [];
        $end = min($highestRow, $limit + 1);
        for ($row = 2; $row <= $end; $row++) {
            $line = [];
            for ($col = 1; $col <= $highestColumnIndex; $col++) {
                $line[] = $this->cellString($worksheet->getCell([$col, $row]));
            }
            if ($this->rowIsEmpty($line)) {
                continue;
            }
            $rows[] = $line;
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'total' => max($highestRow - 1, 0),
        ];
    }

    /**
     * @param  array<string, int|string|null>  $mapping
     * @return list<array<string, mixed>>
     */
    public function mappedRows(string $path, string $sheetName, array $mapping): array
    {
        if ($this->prefersStreaming($path)) {
            $sheetPath = $this->streaming->resolveSheetPath($path, $sheetName);
            $scan = $this->streaming->scanSheet($path, $sheetPath);
            $headerRow = $scan['header_row'];
            $mapped = [];

            foreach ($scan['rows'] as $offset => $line) {
                $record = [];
                foreach ($mapping as $field => $columnIndex) {
                    if ($columnIndex === null || $columnIndex === '') {
                        continue;
                    }
                    $record[$field] = $line[(int) $columnIndex] ?? null;
                }

                if ($this->rowIsEmpty(array_values($record))) {
                    continue;
                }

                $record['_row'] = $headerRow + $offset + 1;
                $mapped[] = $record;
            }

            return $mapped;
        }

        $worksheet = $this->worksheet($path, $sheetName);
        $highestRow = (int) $worksheet->getHighestDataRow();
        $mapped = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            $record = [];
            foreach ($mapping as $field => $columnIndex) {
                if ($columnIndex === null || $columnIndex === '') {
                    continue;
                }
                $col = ((int) $columnIndex) + 1;
                $record[$field] = $this->cellString($worksheet->getCell([$col, $row]));
            }

            if ($this->rowIsEmpty(array_values($record))) {
                continue;
            }

            $record['_row'] = $row;
            $mapped[] = $record;
        }

        return $mapped;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return list<array<string, mixed>>
     */
    public function annotateDuplicates(array $records): array
    {
        $existingCustomers = Customer::query()->get();
        $existingByCode = $existingCustomers
            ->filter(fn (Customer $customer) => filled($customer->code))
            ->keyBy(fn (Customer $customer) => CustomerCode::normalize($customer->code));
        $existingByCnpj = $existingCustomers
            ->filter(fn (Customer $customer) => filled($customer->cnpj))
            ->keyBy('cnpj');

        $seenCodes = [];
        $seenCnpjs = [];

        foreach ($records as $index => $record) {
            $flags = [];
            $existing = null;
            $code = $record['code'] ?? null;
            $cnpj = $record['cnpj'] ?? null;
            $normalizedCode = CustomerCode::normalize(is_string($code) ? $code : null);

            if ($code) {
                if ($normalizedCode && isset($seenCodes[$normalizedCode])) {
                    $flags[] = 'Código repetido na planilha';
                }
                if ($normalizedCode) {
                    $seenCodes[$normalizedCode] = true;
                }
                if ($normalizedCode && $existingByCode->has($normalizedCode)) {
                    $existing = $existingByCode->get($normalizedCode);
                    $flags[] = 'Código já cadastrado';
                }
            }

            if ($cnpj) {
                if (isset($seenCnpjs[$cnpj])) {
                    $flags[] = 'CNPJ repetido na planilha';
                }
                $seenCnpjs[$cnpj] = true;
                if ($existingByCnpj->has($cnpj)) {
                    $existing = $existing ?? $existingByCnpj->get($cnpj);
                    $flags[] = 'CNPJ já cadastrado';
                }
            }

            $records[$index]['_existing_id'] = $existing?->id;
            $records[$index]['_flags'] = $flags;
            $records[$index]['_display'] = $record['trade_name'] ?? $record['legal_name'] ?? $code ?? 'Linha '.$record['_row'];
        }

        return $records;
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @return array{imported: int, updated: int, skipped: int, errors: int, error_rows: list<string>}
     */
    public function commit(array $records, bool $updateExisting): array
    {
        $stats = ['imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0, 'error_rows' => []];

        DB::transaction(function () use ($records, $updateExisting, &$stats) {
            foreach ($records as $record) {
                try {
                    $payload = $this->toCustomerPayload($record);
                    $existingId = $record['_existing_id'] ?? null;

                    if ($existingId) {
                        if (! $updateExisting) {
                            $stats['skipped']++;
                            continue;
                        }
                        Customer::query()->whereKey($existingId)->first()?->update($payload);
                        $stats['updated']++;
                        continue;
                    }

                    Customer::query()->create($payload);
                    $stats['imported']++;
                } catch (\Throwable $e) {
                    $stats['errors']++;
                    $stats['error_rows'][] = 'Linha '.($record['_row'] ?? '?').': '.$e->getMessage();
                }
            }
        });

        return $stats;
    }

    private function toCustomerPayload(array $record): array
    {
        $payload = [];
        foreach (array_keys(ColumnMapper::fieldLabels()) as $field) {
            if (! array_key_exists($field, $record)) {
                continue;
            }
            $value = $record[$field];
            $payload[$field] = $value === '' ? null : $value;
        }

        if (array_key_exists('status', $record)) {
            $payload['status'] = $this->normalizeStatus($record['status']);
        } elseif (! isset($payload['status'])) {
            $payload['status'] = CustomerStatus::Active->value;
        }

        foreach (['seller_code', 'seller_name'] as $sellerField) {
            if (isset($payload[$sellerField]) && $payload[$sellerField] === '0') {
                $payload[$sellerField] = null;
            }
        }

        return $payload;
    }

    private function normalizeStatus(mixed $status): string
    {
        if ($status === null || $status === '') {
            return CustomerStatus::Inactive->value;
        }

        $normalized = ColumnMapper::normalize((string) $status);

        return match (true) {
            in_array($normalized, ['ativo', 'active', 'ativado'], true) => CustomerStatus::Active->value,
            in_array($normalized, ['inativo', 'inactive', 'desativado'], true) => CustomerStatus::Inactive->value,
            in_array($normalized, ['fechado', 'closed', 'encerrado'], true) => CustomerStatus::Closed->value,
            default => CustomerStatus::Inactive->value,
        };
    }

    private function normalizeSellerCode(string $code): string
    {
        return $this->streaming->normalizeSellerCode($code);
    }

    private function prefersStreaming(string $path): bool
    {
        if (! str_ends_with(strtolower($path), '.xlsx')) {
            return false;
        }

        $size = @filesize($path) ?: 0;

        return $size >= 5_000_000 || $this->streaming->findClientesSheetName($path) !== null;
    }

    private function worksheet(string $path, string $sheetName): Worksheet
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(false);
        $spreadsheet = $reader->load($path);
        $worksheet = $spreadsheet->getSheetByName($sheetName);

        if (! $worksheet) {
            throw new RuntimeException('A aba selecionada não foi encontrada.');
        }

        return $worksheet;
    }

    private function cellString(Cell $cell): ?string
    {
        $value = $cell->getValue();

        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value) && $cell->getDataType() === \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC) {
            $formatted = (string) $cell->getFormattedValue();
            if ($formatted !== '' && ! str_contains($formatted, 'E')) {
                return trim($formatted);
            }
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    /**
     * @param  list<mixed>  $values
     */
    private function rowIsEmpty(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }
}