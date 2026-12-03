<?php

namespace App\Services;

use App\Models\User;
use App\Models\Visit;
use App\Support\VisitMarketShares;
use App\Support\VisitReportRow;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitWeeklyReportExport
{
    /**
     * @param  Collection<int, Visit>  $visits
     */
    public function download(User $user, Carbon $from, Carbon $to, Collection $visits): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Visitas');

        $this->buildSheet($sheet, $user, $from, $to, $visits);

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

    /**
     * @param  Collection<int, Visit>  $visits
     */
    private function buildSheet(Worksheet $sheet, User $user, Carbon $from, Carbon $to, Collection $visits): void
    {
        $sheet->mergeCells('A1:W1');
        $sheet->setCellValue('A1', 'RELATÓRIO DE VISITAS - SEMANAL');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'NOME:');
        $sheet->setCellValue('B2', $user->name);
        $sheet->setCellValue('D2', 'DATA:');
        $sheet->setCellValue('E2', $from->format('d/m/Y').' a '.$to->format('d/m/Y'));

        $headerRow = 4;
        $subHeaderRow = 5;

        $staticHeaders = [
            'A' => 'Seq',
            'B' => 'DATA',
            'C' => 'CÓDIGO',
            'D' => 'PDV VISITADO',
            'E' => 'CIDADE',
            'F' => 'CONTATO',
            'G' => 'QUEM ATENDE?',
            'H' => 'STATUS',
        ];

        foreach ($staticHeaders as $col => $label) {
            $sheet->mergeCells("{$col}{$headerRow}:{$col}{$subHeaderRow}");
            $sheet->setCellValue("{$col}{$headerRow}", $label);
        }

        $exhaustStart = 'I';
        $exhaustEnd = 'Q';
        $sheet->mergeCells("{$exhaustStart}{$headerRow}:{$exhaustEnd}{$headerRow}");
        $sheet->setCellValue("{$exhaustStart}{$headerRow}", 'Escapamentos (%)');

        $colIndex = 'I';
        foreach (VisitMarketShares::EXHAUST_KEYS as $key) {
            $sheet->setCellValue("{$colIndex}{$subHeaderRow}", VisitMarketShares::EXHAUST_LABELS[$key]);
            $colIndex++;
        }

        $catalystStart = 'R';
        $catalystEnd = 'V';
        $sheet->mergeCells("{$catalystStart}{$headerRow}:{$catalystEnd}{$headerRow}");
        $sheet->setCellValue("{$catalystStart}{$headerRow}", 'Catalisador (%)');

        $colIndex = 'R';
        foreach (VisitMarketShares::CATALYST_KEYS as $key) {
            $sheet->setCellValue("{$colIndex}{$subHeaderRow}", VisitMarketShares::CATALYST_LABELS[$key]);
            $colIndex++;
        }

        $sheet->mergeCells("W{$headerRow}:W{$subHeaderRow}");
        $sheet->setCellValue("W{$headerRow}", 'OBSERVAÇÃO');

        $headerRange = "A{$headerRow}:W{$subHeaderRow}";
        $sheet->getStyle($headerRange)->getFont()->setBold(true);
        $sheet->getStyle($headerRange)->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $yellow = Fill::FILL_SOLID;
        $sheet->getStyle('I5')->getFill()->setFillType($yellow)->getStartColor()->setRGB('FFFF00');
        $sheet->getStyle('R5')->getFill()->setFillType($yellow)->getStartColor()->setRGB('FFFF00');

        $row = $subHeaderRow + 1;
        $seq = 1;
        foreach ($visits as $visit) {
            $customer = $visit->customer;
            $sheet->setCellValue("A{$row}", $seq);
            $sheet->setCellValue("B{$row}", VisitReportRow::visitDate($visit));
            $sheet->setCellValue("C{$row}", $customer->code);
            $sheet->setCellValue("D{$row}", $customer->displayName());
            $sheet->setCellValue("E{$row}", $customer->city);
            $sheet->setCellValue("F{$row}", $customer->contact_name);
            $sheet->setCellValue("G{$row}", VisitReportRow::quemAtende($customer));
            $sheet->setCellValue("H{$row}", VisitReportRow::statusLabel($visit));

            $colIndex = 'I';
            foreach (VisitMarketShares::EXHAUST_KEYS as $key) {
                $value = VisitMarketShares::shareValue($visit->exhaust_shares, $key);
                if ($value !== null) {
                    $sheet->setCellValue("{$colIndex}{$row}", $value);
                }
                $colIndex++;
            }

            $colIndex = 'R';
            foreach (VisitMarketShares::CATALYST_KEYS as $key) {
                $value = VisitMarketShares::shareValue($visit->catalyst_shares, $key);
                if ($value !== null) {
                    $sheet->setCellValue("{$colIndex}{$row}", $value);
                }
                $colIndex++;
            }

            $sheet->setCellValue("W{$row}", $visit->notes);
            $sheet->getStyle("W{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

            $row++;
            $seq++;
        }

        if ($visits->isEmpty()) {
            $sheet->setCellValue("A{$row}", 'Nenhuma visita no período.');
            $sheet->mergeCells("A{$row}:W{$row}");
            $row++;
        }

        $lastRow = max($row - 1, $subHeaderRow);
        $dataRange = "A{$headerRow}:W{$lastRow}";
        $sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $gray = Fill::FILL_SOLID;
        $dataStart = $subHeaderRow + 1;
        if ($lastRow >= $dataStart) {
            $sheet->getStyle("D{$dataStart}:D{$lastRow}")->getFill()->setFillType($gray)->getStartColor()->setRGB('E7E6E6');
            $sheet->getStyle("E{$dataStart}:E{$lastRow}")->getFill()->setFillType($gray)->getStartColor()->setRGB('E7E6E6');
            $sheet->getStyle("G{$dataStart}:G{$lastRow}")->getFill()->setFillType($gray)->getStartColor()->setRGB('E7E6E6');
        }

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        foreach (range('I', 'V') as $column) {
            $sheet->getColumnDimension($column)->setWidth(9);
        }
        $sheet->getColumnDimension('W')->setWidth(22);
        $sheet->getColumnDimension('W')->setAutoSize(false);

        if ($lastRow >= $dataStart) {
            $sheet->getStyle("W{$dataStart}:W{$lastRow}")
                ->getAlignment()
                ->setWrapText(true)
                ->setVertical(Alignment::VERTICAL_TOP);
        }

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setPrintArea("A1:W{$lastRow}");
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd($headerRow, $subHeaderRow);

        $margins = $sheet->getPageMargins();
        $margins->setTop(0.787);
        $margins->setBottom(0.787);
        $margins->setLeft(0.512);
        $margins->setRight(0.512);
        $margins->setHeader(0.3);
        $margins->setFooter(0.3);
    }
}