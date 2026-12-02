<?php

namespace App\Services;

use RuntimeException;
use XMLReader;
use ZipArchive;

class XlsxStreamingReader
{
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * @return list<string>
     */
    public function sheetNames(string $path): array
    {
        $zip = $this->openZip($path);
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();

        if ($workbook === false || $rels === false) {
            throw new RuntimeException('Workbook inválido.');
        }

        $relMap = [];
        $relsXml = new XMLReader;
        $relsXml->XML($rels);
        while ($relsXml->read()) {
            if ($relsXml->nodeType === XMLReader::ELEMENT && $relsXml->localName === 'Relationship') {
                $relMap[$relsXml->getAttribute('Id')] = $relsXml->getAttribute('Target');
            }
        }
        $relsXml->close();

        $sheets = [];
        $wb = new XMLReader;
        $wb->XML($workbook);
        while ($wb->read()) {
            if ($wb->nodeType !== XMLReader::ELEMENT || $wb->localName !== 'sheet') {
                continue;
            }
            $name = $wb->getAttribute('name');
            $rid = $wb->getAttribute('r:id') ?? $wb->getAttribute('id');
            $target = $relMap[$rid] ?? null;
            if ($name && $target) {
                $sheets[$name] = 'xl/'.ltrim(str_replace(['../'], '', $target), '/');
            }
        }
        $wb->close();

        return array_keys($sheets);
    }

    public function resolveSheetPath(string $path, string $sheetName): string
    {
        $zip = $this->openZip($path);
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();

        $relMap = [];
        $relsXml = new XMLReader;
        $relsXml->XML($rels);
        while ($relsXml->read()) {
            if ($relsXml->nodeType === XMLReader::ELEMENT && $relsXml->localName === 'Relationship') {
                $relMap[$relsXml->getAttribute('Id')] = $relsXml->getAttribute('Target');
            }
        }
        $relsXml->close();

        $wb = new XMLReader;
        $wb->XML($workbook);
        while ($wb->read()) {
            if ($wb->nodeType !== XMLReader::ELEMENT || $wb->localName !== 'sheet') {
                continue;
            }
            if (trim($wb->getAttribute('name')) !== trim($sheetName)) {
                continue;
            }
            $rid = $wb->getAttribute('r:id') ?? $wb->getAttribute('id');
            $target = $relMap[$rid] ?? null;
            if ($target) {
                return 'xl/'.ltrim(str_replace(['../'], '', $target), '/');
            }
        }

        throw new RuntimeException("A aba {$sheetName} não foi encontrada.");
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(string $path): array
    {
        $zip = $this->openZip($path);
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        if ($xml === false) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;
        $reader->XML($xml);
        $buffer = '';

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                $buffer = '';
            }
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 't') {
                $buffer .= $reader->readInnerXML();
            }
            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                $strings[] = html_entity_decode(strip_tags($buffer));
            }
        }
        $reader->close();

        return $strings;
    }

    private function columnIndex(string $cellReference): int
    {
        if (! preg_match('/^([A-Z]+)/', strtoupper($cellReference), $matches)) {
            return 0;
        }

        $letters = $matches[1];
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }

    /**
     * @return array{headers: list<string>, header_row: int, rows: list<list<string|null>>, total: int}
     */
    public function scanSheet(
        string $path,
        string $sheetPath,
        int $maxColumn = 40,
        int $maxEmptyRows = 25,
        int $maxRow = 20000,
    ): array {
        $strings = $this->sharedStrings($path);
        $zip = $this->openZip($path);
        $sheetXml = $zip->getStream($sheetPath);
        if ($sheetXml === false) {
            throw new RuntimeException('Não foi possível ler a aba.');
        }

        $tmpSheet = tempnam(sys_get_temp_dir(), 'sc-sheet-');
        $tmpHandle = fopen($tmpSheet, 'w');
        stream_copy_to_stream($sheetXml, $tmpHandle);
        fclose($tmpHandle);
        fclose($sheetXml);
        $zip->close();

        $reader = new XMLReader;
        $reader->open($tmpSheet);

        $rows = [];
        $headerRow = null;
        $headers = [];
        $emptyStreak = 0;
        $total = 0;

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->localName !== 'row') {
                continue;
            }

            $rowNumber = (int) $reader->getAttribute('r');
            if ($rowNumber > $maxRow) {
                break;
            }

            $line = [];
            $rowHasValue = false;
            $rowXml = $reader->readOuterXML();
            $rowReader = new XMLReader;
            $rowReader->XML($rowXml);

            while ($rowReader->read()) {
                if ($rowReader->nodeType !== XMLReader::ELEMENT || $rowReader->localName !== 'c') {
                    continue;
                }
                $ref = $rowReader->getAttribute('r') ?? '';
                $col = $this->columnIndex($ref);
                if ($col >= $maxColumn) {
                    continue;
                }

                $type = $rowReader->getAttribute('t');
                $value = null;
                $inner = $rowReader->readOuterXML();
                if (preg_match('/<v>(.*?)<\/v>/', $inner, $m)) {
                    $raw = html_entity_decode($m[1]);
                    $value = $type === 's' ? ($strings[(int) $raw] ?? $raw) : $raw;
                } elseif (preg_match('/<t[^>]*>(.*?)<\/t>/s', $inner, $m)) {
                    $value = html_entity_decode(strip_tags($m[1]));
                }

                if ($value !== null && trim($value) !== '') {
                    $line[$col] = trim($value);
                    $rowHasValue = true;
                }
            }
            $rowReader->close();

            if (! $rowHasValue) {
                $emptyStreak++;
                if ($headerRow !== null && $emptyStreak >= $maxEmptyRows) {
                    break;
                }
                continue;
            }

            $emptyStreak = 0;

            if ($headerRow === null) {
                $normalized = array_map(fn ($v) => ColumnMapper::normalize((string) $v), array_values($line));
                $match = collect($normalized)->filter(fn ($v) => in_array($v, ['codigo', 'codigo cliente', 'cod', 'loja'], true))->count();
                if ($match >= 1) {
                    $headerRow = $rowNumber;
                    ksort($line);
                    $maxIndex = max(array_keys($line));
                    for ($i = 0; $i <= $maxIndex; $i++) {
                        $headers[$i] = $line[$i] ?? 'Coluna '.($i + 1);
                    }
                }
                continue;
            }

            if ($rowNumber <= $headerRow) {
                continue;
            }

            ksort($line);
            $maxIndex = max(array_keys($headers));
            $normalizedRow = [];
            for ($i = 0; $i <= $maxIndex; $i++) {
                $normalizedRow[] = $line[$i] ?? null;
            }
            if ($this->rowIsEmpty($normalizedRow)) {
                $emptyStreak++;
                if ($emptyStreak >= $maxEmptyRows) {
                    break;
                }
                continue;
            }

            $rows[] = $normalizedRow;
            $total++;
        }

        $reader->close();
        @unlink($tmpSheet);

        return [
            'headers' => array_values($headers),
            'header_row' => $headerRow ?? 0,
            'rows' => $rows,
            'total' => $total,
        ];
    }

    public function findClientesSheetName(string $path): ?string
    {
        foreach ($this->sheetNames($path) as $name) {
            if (ColumnMapper::normalize($name) === 'clientes') {
                return $name;
            }
        }

        return null;
    }

    public function findSalesRepSheetName(string $path): ?string
    {
        foreach ($this->sheetNames($path) as $name) {
            $normalized = ColumnMapper::normalize($name);
            if (str_contains($normalized, 'vendedor')) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<string, string> código do vendedor => nome
     */
    public function scanSalesRepDirectory(string $path, ?string $sheetName = null): array
    {
        $sheetName ??= $this->findSalesRepSheetName($path);
        if (! $sheetName) {
            return [];
        }

        $strings = $this->sharedStrings($path);
        $sheetPath = $this->resolveSheetPath($path, $sheetName);
        $zip = $this->openZip($path);
        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $directory = [];
        if (! preg_match_all('/<row[^>]*r="(\d+)"[^>]*>(.*?)<\/row>/s', $sheetXml, $matches, PREG_SET_ORDER)) {
            return [];
        }

        foreach ($matches as $match) {
            $rowXml = $match[2];
            $code = null;
            $name = null;

            if (preg_match('/<c r="A\d+"[^>]*?(?:\st="s")?[^>]*><v>(.*?)<\/v>/', $rowXml, $codeMatch)) {
                $raw = html_entity_decode($codeMatch[1]);
                $code = $codeMatch[0] && str_contains($codeMatch[0], 't="s"')
                    ? ($strings[(int) $raw] ?? null)
                    : $raw;
            }

            if (preg_match('/<c r="B\d+"[^>]*?(?:\st="s")?[^>]*><v>(.*?)<\/v>/', $rowXml, $nameMatch)) {
                $raw = html_entity_decode($nameMatch[1]);
                $name = str_contains($nameMatch[0], 't="s"')
                    ? ($strings[(int) $raw] ?? null)
                    : $raw;
            }

            $code = is_string($code) ? trim($code) : null;
            $name = is_string($name) ? trim($name) : null;

            if ($code === null || $code === '' || ! is_numeric($code) || $name === null || $name === '') {
                continue;
            }

            $directory[$this->normalizeSellerCode($code)] = $name;
        }

        return $directory;
    }

    public function normalizeSellerCode(string $code): string
    {
        $code = trim($code);
        if ($code !== '' && preg_match('/^\d+$/', $code)) {
            return (string) ((int) $code);
        }

        return $code;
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

    private function openZip(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Não foi possível abrir a planilha.');
        }

        return $zip;
    }
}