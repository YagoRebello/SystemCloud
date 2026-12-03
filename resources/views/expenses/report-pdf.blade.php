<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de despesas</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #000; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        td, th { border: 1px solid #000; padding: 3px 4px; vertical-align: middle; }
        .no-border { border: none !important; }
        .title { text-align: center; font-weight: bold; font-size: 11px; padding: 6px; border: 2px solid #000; }
        .label { font-weight: bold; text-align: left; }
        .money { text-align: center; white-space: nowrap; }
        .section { font-weight: bold; text-align: left; background: #f5f5f5; }
        .note { background: #d9d9d9; font-size: 7.5px; font-style: italic; text-align: center; }
        .total-row { font-weight: bold; background: #f0f0f0; }
        .outer { border: 2px solid #000; }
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
    <table class="outer">
        <tr>
            <td colspan="8" class="title no-border" style="border-bottom: 1px solid #000;">RELATÓRIO DE DESPESAS - (SEMANAL)</td>
        </tr>
        <tr>
            <td colspan="5" class="no-border" style="border-right: 1px solid #000;">
                <strong>(1) Colaborador/Prestador:</strong> {{ $report->collaborator }}
            </td>
            <td colspan="3" class="no-border">
                <strong>(A) Adiantamento Inicial:</strong> {{ ExpenseMoneyFormat::br((float) $report->initial_advance) }}
            </td>
        </tr>
        <tr>
            <td colspan="4" class="no-border" style="border-right: 1px solid #000;">
                <strong>(2) Tomador/Empresa contratante:</strong> {{ $report->company }}
            </td>
            <td colspan="4" class="no-border">
                <strong>(4) Cargo/Serviço:</strong> {{ $report->job_title }}
            </td>
        </tr>
        <tr>
            <td colspan="8" class="no-border">
                <strong>(3) Período:</strong>
                De: {{ $report->period_from->format('d/m/Y') }}
                &nbsp;&nbsp; Até: {{ $report->period_to->format('d/m/Y') }}
            </td>
        </tr>
        <tr>
            <th class="label" style="width: 22%;">(5) Data:</th>
            @foreach ($dayLabels as $i => $label)
                <th class="money" style="width: 9%;">
                    {{ $label }}<br>
                    <span style="font-weight: normal; font-size: 7px;">{{ $dayDates[$days[$i]]->format('d/m/Y') }}</span>
                </th>
            @endforeach
            <th class="money" style="width: 11%;">TOTAL</th>
        </tr>
        @foreach ($mainLines as $index => $line)
            <tr>
                <td class="label">{{ $line['label'] !== '' ? $line['label'] : ' ' }}</td>
                @foreach ($days as $day)
                    <td class="money">{{ ExpenseMoneyFormat::br($line['days'][$day] ?? null) }}</td>
                @endforeach
                <td class="money">{{ ExpenseMoneyFormat::br((float) ($mainTotals[$index] ?? 0)) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="8" class="section">Despesas Com Veículo da Empresa</td>
        </tr>
        @foreach ($vehicleLines as $index => $line)
            <tr>
                <td class="label">{{ $line['label'] !== '' ? $line['label'] : ' ' }}</td>
                @foreach ($days as $day)
                    <td class="money">{{ ExpenseMoneyFormat::br($line['days'][$day] ?? null) }}</td>
                @endforeach
                <td class="money">{{ ExpenseMoneyFormat::br((float) ($vehicleTotals[$index] ?? 0)) }}</td>
            </tr>
        @endforeach
        <tr>
            <td colspan="4" class="no-border" style="border-right: 1px solid #000;">
                <strong>(6) Carro:</strong> {{ $report->car ?: ' ' }}
            </td>
            <td colspan="4" class="no-border">
                <strong>(7) Placa:</strong> {{ $report->license_plate ?: ' ' }}
            </td>
        </tr>
        <tr>
            <td class="label">KMs rodados</td>
            @foreach ($days as $day)
                <td class="money">{{ ExpenseMoneyFormat::km($kmByDay[$day] ?? null) }}</td>
            @endforeach
            <td class="money">-</td>
        </tr>
        <tr>
            <td class="label">(8) R$ por KMs</td>
            @foreach ($days as $day)
                <td class="money">{{ ExpenseMoneyFormat::br($rateByDay[$day] ?? null) }}</td>
            @endforeach
            <td class="money">{{ ExpenseMoneyFormat::br((float) ($computed['rate_line_total'] ?? 0)) }}</td>
        </tr>
        <tr class="total-row">
            <td class="label">Total Geral</td>
            @foreach ($days as $day)
                <td class="money">{{ ExpenseMoneyFormat::br((float) ($dailyTotals[$day] ?? 0)) }}</td>
            @endforeach
            <td class="money">{{ ExpenseMoneyFormat::br((float) ($computed['grand_total'] ?? 0)) }}</td>
        </tr>
        <tr>
            <td colspan="8" class="note no-border" style="border: 1px solid #000;">
                *Preencher a linha Adiantamento (B) com o valor (A) Adiantamento inicial, apenas no caso de desligamento.
            </td>
        </tr>
        <tr>
            <td colspan="5" class="label no-border" style="border-right: 1px solid #000;">
                <strong>(B) Adiantamento:</strong> {{ ExpenseMoneyFormat::br($report->advance_b) }}
            </td>
            <td colspan="3" class="label no-border">
                <strong>Diferença a Receber/Devolver:</strong>
                {{ ExpenseMoneyFormat::brSigned((float) ($computed['difference'] ?? 0)) }}
            </td>
        </tr>
        <tr>
            <td colspan="8" class="no-border" style="padding-top: 8px;">
                <strong>(9) Motivo da despesa:</strong><br>
                <span style="display: block; min-height: 36px; margin-top: 4px;">{{ $report->expense_reason ?: ' ' }}</span>
            </td>
        </tr>
    </table>
</body>
</html>