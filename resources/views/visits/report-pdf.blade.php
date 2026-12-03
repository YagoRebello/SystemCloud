@php
    use App\Support\VisitMarketShares;
    use App\Support\VisitReportRow;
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
        @page { size: A4 portrait; margin: 18mm 15mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; line-height: 1.45; }
        h1 { font-size: 16px; margin: 0 0 4px; color: #0f172a; }
        .subtitle { font-size: 9px; color: #64748b; margin-bottom: 14px; }
        .meta { margin-bottom: 14px; color: #475569; font-size: 9px; }
        .meta strong { color: #0f172a; }
        .summary { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; margin-bottom: 16px; }
        .summary p { margin: 0 0 4px; font-size: 9px; }
        .visit-card { border: 1px solid #cbd5e1; margin-bottom: 12px; padding: 12px 14px; page-break-inside: avoid; }
        .visit-title { font-weight: bold; font-size: 11px; color: #0f172a; margin-bottom: 4px; }
        .visit-sub { font-size: 9px; color: #64748b; margin-bottom: 8px; }
        .info-table { width: 100%; margin-bottom: 8px; border-collapse: collapse; }
        .info-table td { padding: 3px 8px 3px 0; vertical-align: top; font-size: 9px; }
        .info-table .label { color: #64748b; width: 95px; }
        h3 { font-size: 9px; margin: 8px 0 4px; color: #334155; font-weight: bold; }
        table.shares { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 8px; }
        table.shares th, table.shares td { border: 1px solid #e2e8f0; padding: 3px 4px; text-align: center; }
        table.shares th { background: #f1f5f9; font-weight: bold; }
        .notes { margin-top: 6px; padding: 8px 10px; background: #f8fafc; border-left: 3px solid #94a3b8; font-size: 9px; }
        .footer { margin-top: 20px; font-size: 8px; color: #94a3b8; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <h1>Relatório de visitas</h1>
    <p class="subtitle">System Cloud</p>
    <p class="meta">
        <strong>Promotor:</strong> {{ $user->name }}<br>
        <strong>Período:</strong> {{ $from->timezone(VisitReportRow::REPORT_TIMEZONE)->format('d/m/Y') }} a {{ $to->timezone(VisitReportRow::REPORT_TIMEZONE)->format('d/m/Y') }}<br>
        <strong>Gerado em:</strong> {{ $generatedAt->format('d/m/Y H:i') }}
    </p>

    <div class="summary">
        <p><strong>{{ $visits->count() }}</strong> visita(s) neste relatório</p>
        @foreach ($statusCounts as $statusValue => $count)
            @php $status = \App\Enums\VisitStatus::from($statusValue); @endphp
            <p>{{ $status->label() }}: {{ $count }}</p>
        @endforeach
    </div>

    @forelse ($visits as $index => $visit)
        @php $customer = $visit->customer; @endphp
        <div class="visit-card">
            <div class="visit-title">{{ $index + 1 }}. {{ $customer->displayName() }}@if ($customer->code) ({{ $customer->code }})@endif</div>
            <div class="visit-sub">{{ VisitReportRow::visitDate($visit) }} — {{ VisitReportRow::statusLabel($visit) }}</div>

            <table class="info-table">
                <tr>
                    <td class="label">Cidade</td>
                    <td>{{ $customer->city ?: '—' }}</td>
                    <td class="label">Contato</td>
                    <td>{{ $customer->contact_name ?: '—' }}</td>
                </tr>
                <tr>
                    <td class="label">Quem atende</td>
                    <td colspan="3">{{ VisitReportRow::quemAtende($customer) ?: '—' }}</td>
                </tr>
            </table>

            <h3>Escapamentos (%)</h3>
            <table class="shares">
                <tr>
                    @foreach (VisitMarketShares::EXHAUST_LABELS as $label)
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
                    @foreach (VisitMarketShares::CATALYST_LABELS as $label)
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
    @empty
        <p>Nenhuma visita selecionada.</p>
    @endforelse

    <p class="footer">System Cloud — relatório gerado automaticamente</p>
</body>
</html>