<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use App\Support\VisitMarketShares;
use App\Support\VisitReportRow;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitWeeklyReportExport
{
    public const TEMPLATE_STORAGE_PATH = 'app/templates/MODELO_RELATORIO_VISITAS.xlsx';

    public const TEMPLATE_RESOURCE_PATH = 'templates/MODELO_RELATORIO_VISITAS.xlsx';

    private const DATA_START_ROW = 6;

    /** @var list<string> */
    public const EXHAUST_TEMPLATE_KEYS = [
        'potential',
        'mastra',
        'tuper',
        'scapex',
        'aman',
        'pioneiro',
        'others',
    ];

    /** @var list<string> Colunas A–H + I–O + P + Q–U + V */
    private const DATA_COLUMNS = [
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H',
        'I', 'J', 'K', 'L', 'M', 'N', 'O',
        'P',
        'Q', 'R', 'S', 'T', 'U',
        'V',
    ];

    /**
     * @param  Collection<int, Visit>  $visits
     */
    public function download(User $user, Carbon $from, Carbon $to, Collection $visits): StreamedResponse
    {
        $spreadsheet = $this->loadTemplateSpreadsheet();
        $sheet = $spreadsheet->getSheetByName('Visitas') ?? $spreadsheet->getActiveSheet();

        $this->fillSheet($sheet, $user, $from, $to, $visits);

        $filename = sprintf(
            'relatorio-visitas-%s-a-%s.xlsx',
            $from->format('Y-m-d'),
            $to->format('Y-m-d'),
        );

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function templatePath(): string
    {
        $storagePath = storage_path(self::TEMPLATE_STORAGE_PATH);
        if (is_readable($storagePath)) {
            return $storagePath;
        }

        $resourcePath = resource_path(self::TEMPLATE_RESOURCE_PATH);
        if (is_readable($resourcePath)) {
            return $resourcePath;
        }

        throw new RuntimeException(
            'Modelo MODELO_RELATORIO_VISITAS.xlsx não encontrado. Verifique o deploy da aplicação.'
        );
    }

    public function loadTemplateSpreadsheet(): Spreadsheet
    {
        return IOFactory::load($this->templatePath());
    }

    /**
     * @param  Collection<int, Visit>  $visits
     */
    private function fillSheet(Worksheet $sheet, User $user, Carbon $from, Carbon $to, Collection $visits): void
    {
        $tz = VisitReportRow::REPORT_TIMEZONE;
        $fromSp = $from->copy()->timezone($tz);
        $toSp = $to->copy()->timezone($tz);

        $sheet->setCellValue('B2', $user->name);
        $sheet->setCellValue('E2', $fromSp->format('d/m/Y').' a '.$toSp->format('d/m/Y'));

        $count = $visits->count();
        if ($count === 0) {
            return;
        }

        if ($count > 1) {
            $sheet->insertNewRowBefore(self::DATA_START_ROW + 1, $count - 1);
        }

        $seq = 1;
        foreach ($visits as $visit) {
            $row = self::DATA_START_ROW + $seq - 1;
            if ($row > self::DATA_START_ROW) {
                $this->duplicateDataRowStyle($sheet, self::DATA_START_ROW, $row);
            }

            $this->fillVisitRow($sheet, $row, $seq, $visit);
            $seq++;
        }

        $lastRow = self::DATA_START_ROW + $count - 1;
        $sheet->getPageSetup()->setPrintArea("A1:V{$lastRow}");
    }

    private function duplicateDataRowStyle(Worksheet $sheet, int $templateRow, int $targetRow): void
    {
        foreach (self::DATA_COLUMNS as $column) {
            $sheet->duplicateStyle(
                $sheet->getStyle("{$column}{$templateRow}"),
                "{$column}{$targetRow}",
            );
        }
    }

    private function fillVisitRow(Worksheet $sheet, int $row, int $seq, Visit $visit): void
    {
        $customer = $visit->customer;
        if ($customer === null) {
            throw new RuntimeException("A visita #{$visit->id} não possui cliente vinculado.");
        }

        $notes = (string) ($visit->notes ?? '');

        $sheet->setCellValue("A{$row}", $seq);
        $sheet->setCellValue(
            "B{$row}",
            Date::PHPToExcel(
                $visit->visited_at
                    ->timezone(VisitReportRow::REPORT_TIMEZONE)
                    ->startOfDay()
                    ->toDateTime(),
            ),
        );

        $code = self::numericCustomerCode($customer);
        if ($code !== null) {
            $sheet->setCellValue("C{$row}", $code);
        }

        $sheet->setCellValue("D{$row}", mb_substr($customer->displayName(), 0, 20));
        $sheet->setCellValue("E{$row}", $customer->city);
        $sheet->setCellValue("F{$row}", $customer->contact_name);
        $sheet->setCellValue("G{$row}", VisitReportRow::quemAtende($customer));
        $sheet->setCellValue("H{$row}", VisitReportRow::statusLabel($visit));

        $col = 'I';
        foreach (self::EXHAUST_TEMPLATE_KEYS as $key) {
            $this->setShareCell($sheet, "{$col}{$row}", VisitMarketShares::shareValue($visit->exhaust_shares, $key));
            $col++;
        }

        $col = 'Q';
        foreach (VisitMarketShares::CATALYST_KEYS as $key) {
            $this->setShareCell($sheet, "{$col}{$row}", VisitMarketShares::shareValue($visit->catalyst_shares, $key));
            $col++;
        }

        $sheet->setCellValue("V{$row}", $notes);

        $obsLen = mb_strlen($notes);
        $height = $obsLen > 0
            ? max(15, 15 * (int) ceil($obsLen / 55))
            : 15;
        $sheet->getRowDimension($row)->setRowHeight((float) $height);
    }

    private function setShareCell(Worksheet $sheet, string $coordinate, ?float $value): void
    {
        if ($value === null) {
            $sheet->setCellValue($coordinate, null);

            return;
        }

        $sheet->setCellValue($coordinate, (int) round($value));
    }

    public static function numericCustomerCode(Customer $customer): ?int
    {
        $code = trim((string) ($customer->code ?? ''));
        if ($code === '' || ! preg_match('/^\d+$/', $code)) {
            return null;
        }

        return (int) $code;
    }
}