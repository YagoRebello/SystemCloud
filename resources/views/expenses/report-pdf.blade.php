<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de despesas</title>
    <style>
        @page {
            margin: 8mm 8mm 6mm 8mm;
            size: A4 landscape;
        }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #000;
            margin: 0;
            line-height: 1.15;
        }
        table.sheet {
            border-collapse: collapse;
            width: 100%;
            border: 1px solid #000;
        }
        table.sheet td,
        table.sheet th {
            border: 1px solid #000;
            padding: 2px 3px;
            vertical-align: middle;
        }
        .title-row td {
            text-align: center;
            font-weight: bold;
            font-size: 11px;
            padding: 4px 3px;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }
        .header-label { font-weight: bold; white-space: nowrap; }
        .header-value { font-weight: normal; }
        .money { text-align: center; white-space: nowrap; }
        .label-col {
            text-align: left;
            font-weight: bold;
            width: 20%;
        }
        .section-title td {
            text-align: center;
            font-weight: bold;
            font-size: 8px;
            padding: 2px 3px;
            background-color: #f3f3f3;
        }
        .note-row td {
            background-color: #d9d9d9;
            font-size: 6.5px;
            font-style: italic;
            text-align: center;
            padding: 2px 4px;
            line-height: 1.2;
        }
        .total-row td {
            font-weight: bold;
            background-color: #f0f0f0;
        }
        tbody.sheet-footer tr {
            page-break-inside: avoid;
        }
        .motivo-row td {
            vertical-align: top;
            padding: 3px 5px;
        }
        .motivo-body {
            display: inline;
            font-weight: normal;
            word-wrap: break-word;
        }
        .signature-row td {
            border-left: 1px solid #000;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
            border-top: none;
            text-align: center;
            padding: 2px 8px 5px;
            font-size: 8px;
        }
        .signature-line {
            display: inline-block;
            width: 40%;
            margin-top: 12px;
            border-top: 1px solid #000;
            padding-top: 2px;
        }
        .day-head { font-weight: bold; font-size: 8px; }
        .day-date { font-weight: normal; font-size: 6.5px; color: #333; }
        .empty-row td {
            height: 10px;
            padding-top: 1px;
            padding-bottom: 1px;
        }
    </style>
</head>
@php
    use App\Support\ExpenseMoneyFormat;

    $grid = $report->grid;
    $mainLines = $grid['main_lines'] ?? [];
    $vehicleLines = $grid['vehicle_lines'] ?? [];
    $kmByDay = $grid['km_by_day'] ?? [];
    $rateByDay = $grid['rate_by_day'] ?? [];
    $mainTotals = $computed['main_line_totals'] ?? [];
    $vehicleTotals = $computed['vehicle_line_totals'] ?? [];
    $dailyTotals = $computed['daily_totals'] ?? [];
@endphp
<body>
    <table class="sheet">
        <tr class="title-row">
            <td colspan="8">Relatório de despesas</td>
        </tr>
        <tr>
            <td colspan="5">
                <span class="header-label">(1) Colaborador/Prestador:</span>
                <span class="header-value">{{ $report->collaborator }}</span>
            </td>
            <td colspan="3" class="money">
                <span class="header-label">(A) Adiantamento Inicial:</span>
                {{ ExpenseMoneyFormat::br((float) $report->initial_advance) }}
            </td>
        </tr>
        <tr>
            <td colspan="4">
                <span class="header-label">(2) Tomador/Empresa contr.:</span>
                <span class="header-value">{{ $report->company ?: ' ' }}</span>
            </td>
            <td colspan="4">
                <span class="header-label">(4) Cargo/Serviço:</span>
                <span class="header-value">{{ $report->job_title }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="8">
                <span class="header-label">(3) Período:</span>
                <span class="header-value">
                    De: {{ $report->period_from->format('d/m/Y') }}
                    &nbsp;&nbsp;&nbsp;
                    Até: {{ $report->period_to->format('d/m/Y') }}
                </span>
            </td>
        </tr>
        <tr>
            <th class="label-col">
                <span class="header-label">(5) Data:</span>
            </th>
            @foreach ($dayLabels as $i => $label)
                <th class="money">
                    <div class="day-head">{{ $label }}</div>
                    <div class="day-date">{{ $dayDates[$days[$i]]->format('d/m/Y') }}</div>
                </th>
            @endforeach
            <th class="money day-head">TOTAL</th>
        </tr>
        @foreach ($mainLines as $index => $line)
            <tr class="{{ $line['label'] === '' ? 'empty-row' : '' }}">
                <td class="label-col" style="font-weight: {{ $line['label'] !== '' ? 'bold' : 'normal' }};">
                    @if ($line['label'] !== '')
                        {{ $line['label'] }}
                    @else
                        &#160;
                    @endif
                </td>
                @foreach ($days as $day)
                    <td class="money">{{ ExpenseMoneyFormat::br($line['days'][$day] ?? null) }}</td>
                @endforeach
                <td class="money">{{ ExpenseMoneyFormat::br((float) ($mainTotals[$index] ?? 0)) }}</td>
            </tr>
        @endforeach
        <tr class="section-title">
            <td colspan="8">Despesas Com Veículo da Empresa</td>
        </tr>
        @foreach ($vehicleLines as $index => $line)
            <tr class="{{ $line['label'] === '' ? 'empty-row' : '' }}">
                <td class="label-col" style="font-weight: {{ $line['label'] !== '' ? 'bold' : 'normal' }};">
                    @if ($line['label'] !== '')
                        {{ $line['label'] }}
                    @else
                        &#160;
                    @endif
                </td>
                @foreach ($days as $day)
                    <td class="money">{{ ExpenseMoneyFormat::br($line['days'][$day] ?? null) }}</td>
                @endforeach
                <td class="money">{{ ExpenseMoneyFormat::br((float) ($vehicleTotals[$index] ?? 0)) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="4">
                <span class="header-label">(6) Carro:</span>
                <span class="header-value">{{ $report->car ?: ' ' }}</span>
            </td>
            <td colspan="4">
                <span class="header-label">(7) Placa:</span>
                <span class="header-value">{{ $report->license_plate ?: ' ' }}</span>
            </td>
        </tr>
        <tr>
            <td class="label-col">KMs rodados</td>
            @foreach ($days as $day)
                <td class="money">{{ ExpenseMoneyFormat::km($kmByDay[$day] ?? null) }}</td>
            @endforeach
            <td class="money">-</td>
        </tr>
        <tr>
            <td class="label-col">(8) R$ por KMs</td>
            @foreach ($days as $day)
                <td class="money">{{ ExpenseMoneyFormat::br($rateByDay[$day] ?? null) }}</td>
            @endforeach
            <td class="money">{{ ExpenseMoneyFormat::br((float) ($computed['rate_line_total'] ?? 0)) }}</td>
        </tr>
        <tr class="total-row">
            <td class="label-col">Total Geral</td>
            @foreach ($days as $day)
                <td class="money">{{ ExpenseMoneyFormat::brTotal((float) ($dailyTotals[$day] ?? 0)) }}</td>
            @endforeach
            <td class="money">{{ ExpenseMoneyFormat::brTotal((float) ($computed['grand_total'] ?? 0)) }}</td>
        </tr>
        <tbody class="sheet-footer">
            <tr class="note-row">
                <td colspan="8">
                    *Preencher a linha Adiantamento (B) com o valor (A) Adiantamento inicial, apenas no caso de desligamento.
                </td>
            </tr>
            <tr>
                <td colspan="2" class="label-col">(B) Adiantamento:</td>
                <td colspan="2" class="money">{{ ExpenseMoneyFormat::br($report->advance_b) }}</td>
                <td colspan="2" class="label-col">Diferença a Receber/Devolver:</td>
                <td colspan="2" class="money">{{ ExpenseMoneyFormat::br($report->difference_to_receive) }}</td>
            </tr>
            <tr class="motivo-row">
                <td colspan="8">
                    <span class="header-label">(9) Motivo da despesa:</span>
                    <span class="motivo-body">{{ $report->expense_reason ?: ' ' }}</span>
                </td>
            </tr>
            <tr class="signature-row">
                <td colspan="8">
                    <span class="signature-line">Assinatura</span>
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>