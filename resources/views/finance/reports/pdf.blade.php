<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Relatório financeiro</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #f8fafc; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
    <h1>Relatório financeiro</h1>
    <p class="muted">{{ $user->name }} · {{ $report['from']->format('d/m/Y') }} a {{ $report['to']->format('d/m/Y') }}</p>
    <p>Entradas: {{ \App\Support\FinanceMoney::br($report['income']) }} · Despesas: {{ \App\Support\FinanceMoney::br($report['expense']) }} · Saldo: {{ \App\Support\FinanceMoney::br($report['balance']) }} · Reserva: {{ \App\Support\FinanceMoney::br($report['reserved']) }}</p>

    <table>
        <thead>
            <tr>
                <th>Data</th>
                <th>Descrição</th>
                <th>Tipo</th>
                <th>Categoria</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['transactions'] as $transaction)
                <tr>
                    <td>{{ $transaction->occurred_on->format('d/m/Y') }}</td>
                    <td>{{ $transaction->description }}</td>
                    <td>{{ $transaction->type->label() }}</td>
                    <td>{{ $transaction->category?->name ?? '—' }}</td>
                    <td>{{ \App\Support\FinanceMoney::br($transaction->amount_cents) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Nenhuma movimentação no período.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
