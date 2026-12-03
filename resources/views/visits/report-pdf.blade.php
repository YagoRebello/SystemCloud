@php
    use App\Support\VisitMarketShares;
    use App\Support\VisitReportRow;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de visitas</title>
    <style>
        @page { size: A4 landscape; margin: 20mm 13mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7px; color: #111; }
        h1 { text-align: center; font-size: 12px; margin: 0 0 6px; font-weight: bold; }
        .meta { margin-bottom: 8px; font-size: 8px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #333; padding: 2px 1px; text-align: center; vertical-align: middle; word-wrap: break-word; }
        th { font-weight: bold; background: #f8fafc; font-size: 6px; }
        .yellow { background: #ffff00; }
        .gray { background: #e7e6e6; }
        .obs { text-align: left; font-size: 6px; vertical-align: top; }
        .title-row td { border: none; text-align: left; padding: 2px 4px 6px; font-size: 8px; }
    </style>
</head>
<body>
    <h1>RELATÓRIO DE VISITAS - SEMANAL</h1>
    <table style="margin-bottom: 6px; border: none;">
        <tr class="title-row">
            <td style="border:none; width:50%"><strong>NOME:</strong> {{ $user->name }}</td>
            <td style="border:none; width:50%"><strong>DATA:</strong> {{ $from->timezone(VisitReportRow::REPORT_TIMEZONE)->format('d/m/Y') }} a {{ $to->timezone(VisitReportRow::REPORT_TIMEZONE)->format('d/m/Y') }}</td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width:3%">Seq</th>
                <th rowspan="2" style="width:6%">DATA</th>
                <th rowspan="2" style="width:5%">CÓDIGO</th>
                <th rowspan="2" style="width:11%">PDV VISITADO</th>
                <th rowspan="2" style="width:7%">CIDADE</th>
                <th rowspan="2" style="width:7%">CONTATO</th>
                <th rowspan="2" style="width:8%">QUEM ATENDE?</th>
                <th rowspan="2" style="width:6%">STATUS</th>
                <th colspan="{{ count(VisitMarketShares::EXHAUST_KEYS) }}">Escapamentos (%)</th>
                <th colspan="{{ count(VisitMarketShares::CATALYST_KEYS) }}">Catalisador (%)</th>
                <th rowspan="2" style="width:12%">OBSERVAÇÃO</th>
            </tr>
            <tr>
                @foreach (VisitMarketShares::EXHAUST_LABELS as $key => $label)
                    <th class="{{ $key === 'potential' ? 'yellow' : '' }}">{{ $label }}</th>
                @endforeach
                @foreach (VisitMarketShares::CATALYST_LABELS as $key => $label)
                    <th class="{{ $key === 'potential' ? 'yellow' : '' }}">{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($visits as $index => $visit)
                @php $customer = $visit->customer; @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ VisitReportRow::visitDate($visit) }}</td>
                    <td>{{ $customer->code }}</td>
                    <td class="gray" style="text-align:left">{{ $customer->displayName() }}</td>
                    <td class="gray">{{ $customer->city }}</td>
                    <td>{{ $customer->contact_name }}</td>
                    <td class="gray">{{ VisitReportRow::quemAtende($customer) ?: '—' }}</td>
                    <td>{{ VisitReportRow::statusLabel($visit) }}</td>
                    @foreach (VisitMarketShares::EXHAUST_KEYS as $key)
                        <td>{{ VisitMarketShares::shareValue($visit->exhaust_shares, $key) ?? '' }}</td>
                    @endforeach
                    @foreach (VisitMarketShares::CATALYST_KEYS as $key)
                        <td>{{ VisitMarketShares::shareValue($visit->catalyst_shares, $key) ?? '' }}</td>
                    @endforeach
                    <td class="obs">{{ $visit->notes }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="24">Nenhuma visita selecionada.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>