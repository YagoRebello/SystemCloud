@php
    use App\Support\VisitMarketShares;
    use Illuminate\Support\Collection;

    /** @var Collection<int, \App\Models\Visit> $visits */
    $statusCounts = $visits->groupBy(fn ($v) => $v->status->value)->map->count();
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório de visitas</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 28px; line-height: 1.45; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #0f172a; }
        h2 { font-size: 12px; margin: 20px 0 8px; color: #334155; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        h3 { font-size: 11px; margin: 0 0 6px; color: #0f172a; }
        .meta { margin-bottom: 16px; color: #475569; }
        .meta strong { color: #0f172a; }
        .summary { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; margin-bottom: 20px; border-radius: 4px; }
        .summary p { margin: 0 0 4px; }
        .visit-card { border: 1px solid #e2e8f0; margin-bottom: 14px; padding: 12px 14px; page-break-inside: avoid; }
        .visit-head { display: table; width: 100%; margin-bottom: 8px; }
        .visit-head .left { font-weight: bold; font-size: 11px; }
        .visit-head .right { text-align: right; color: #64748b; font-size: 9px; }
        .grid { width: 100%; margin-bottom: 8px; }
        .grid td { padding: 2px 6px 2px 0; vertical-align: top; }
        .label { color: #64748b; width: 90px; }
        table.shares { width: 100%; border-collapse: collapse; margin: 6px 0 8px; font-size: 9px; }
        table.shares th, table.shares td { border: 1px solid #e2e8f0; padding: 4px 6px; text-align: left; }
        table.shares th { background: #f1f5f9; font-weight: bold; }
        .notes { margin-top: 6px; padding: 8px; background: #fafafa; border-left: 3px solid #94a3b8; font-size: 9px; }
        .footer { margin-top: 24px; font-size: 8px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
    <h1>Relatório de visitas</h1>
    <p class="meta">
        <strong>Promotor:</strong> {{ $user->name }} &nbsp;|&nbsp;
        <strong>Período:</strong> {{ $from->timezone('America/Sao_Paulo')->format('d/m/Y') }} a {{ $to->timezone('America/Sao_Paulo')->format('d/m/Y') }}
        &nbsp;|&nbsp;
        <strong>Gerado em:</strong> {{ $generatedAt->format('d/m/Y H:i') }}
    </p>

    <div class="summary">
        <p><strong>{{ $visits->count() }}</strong> visita(s) neste relatório</p>
        @foreach ($statusCounts as $statusValue => $count)
            @php $status = \App\Enums\VisitStatus::from($statusValue); @endphp
            <p>{{ $status->label() }}: {{ $count }}</p>
        @endforeach
    </div>

    @foreach ($visits as $index => $visit)
        @php $customer = $visit->customer; @endphp
        <div class="visit-card">
            <div class="visit-head">
                <div class="left">{{ $index + 1 }}. {{ $customer->displayName() }} @if ($customer->code) ({{ $customer->code }}) @endif</div>
                <div class="right">{{ $visit->visited_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }} — {{ $visit->status->label() }}</div>
            </div>

            <table class="grid">
                <tr>
                    <td class="label">Cidade</td>
                    <td>{{ $customer->city ?: '—' }}</td>
                    <td class="label">Contato</td>
                    <td>{{ $customer->contact_name ?: '—' }}</td>
                </tr>
                <tr>
                    <td class="label">Quem atendeu</td>
                    <td colspan="3">{{ $visit->attended_by ?: '—' }}</td>
                </tr>
            </table>

            <h3>Escapamentos (%)</h3>
            <table class="shares">
                <tr>
                    @foreach (VisitMarketShares::EXHAUST_LABELS as $key => $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach (VisitMarketShares::EXHAUST_KEYS as $key)
                        <td>{{ VisitMarketShares::shareValue($visit->exhaust_shares, $key) ?? '—' }}</td>
                    @endforeach
                </tr>
            </table>

            <h3>Catalisador (%)</h3>
            <table class="shares">
                <tr>
                    @foreach (VisitMarketShares::CATALYST_LABELS as $key => $label)
                        <th>{{ $label }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach (VisitMarketShares::CATALYST_KEYS as $key)
                        <td>{{ VisitMarketShares::shareValue($visit->catalyst_shares, $key) ?? '—' }}</td>
                    @endforeach
                </tr>
            </table>

            @if (filled($visit->notes))
                <div class="notes"><strong>Observações:</strong> {{ $visit->notes }}</div>
            @endif
        </div>
    @endforeach

    @if ($visits->isEmpty())
        <p>Nenhuma visita selecionada.</p>
    @endif

    <p class="footer">System Cloud — relatório gerado automaticamente</p>
</body>
</html>