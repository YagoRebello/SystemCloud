@php
    use App\Support\VisitMarketShares;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de visitas</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        h1 { text-align: center; font-size: 14px; margin: 0 0 8px; }
        .meta { margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #333; padding: 3px 2px; text-align: center; vertical-align: middle; word-wrap: break-word; }
        th { font-weight: bold; background: #f8fafc; }
        .yellow { background: #ffff00; }
        .gray { background: #e7e6e6; }
        .left { text-align: left; }
        .obs { text-align: left; font-size: 8px; }
    </style>
</head>
<body>
    <h1>RELATÓRIO DE VISITAS - SEMANAL</h1>
    <p class="meta"><strong>NOME:</strong> {{ $user->name }} &nbsp;&nbsp; <strong>DATA:</strong> {{ $from->format('d/m/Y') }} a {{ $to->format('d/m/Y') }}</p>

    <table>
        <thead>
            <tr>
                <th rowspan="2">Seq</th>
                <th rowspan="2">DATA</th>
                <th rowspan="2">CÓDIGO</th>
                <th rowspan="2">PDV VISITADO</th>
                <th rowspan="2">CIDADE</th>
                <th rowspan="2">CONTATO</th>
                <th rowspan="2">QUEM ATENDE?</th>
                <th rowspan="2">STATUS</th>
                <th colspan="{{ count(VisitMarketShares::EXHAUST_KEYS) }}">Escapamentos (%)</th>
                <th colspan="{{ count(VisitMarketShares::CATALYST_KEYS) }}">Catalisador (%)</th>
                <th rowspan="2">OBSERVAÇÃO</th>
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
                    <td>{{ $visit->visited_at->timezone('America/Sao_Paulo')->format('d/m/Y') }}</td>
                    <td>{{ $customer->code }}</td>
                    <td class="gray left">{{ $customer->displayName() }}</td>
                    <td class="gray">{{ $customer->city }}</td>
                    <td>{{ $customer->contact_name }}</td>
                    <td class="gray">{{ $visit->attended_by }}</td>
                    <td>{{ $visit->status->label() }}</td>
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
                    <td colspan="24">Nenhuma visita no período.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>