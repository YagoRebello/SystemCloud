@extends('layouts.app')
@section('title', $card->name)
@section('subtitle', 'Faturas do cartão')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('finance.cards.edit', $card) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Editar cartão</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Fechamento</th>
                    <th class="px-4 py-3">Vencimento</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3 text-right">Pendente</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($card->invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3"><a href="{{ route('finance.invoices.show', $invoice) }}" class="text-blue-700">{{ $invoice->closing_date->format('d/m/Y') }}</a></td>
                        <td class="px-4 py-3">{{ $invoice->due_date->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $invoice->status->label() }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\FinanceMoney::br($invoice->total_cents) }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\FinanceMoney::br($invoice->pendingCents()) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhuma fatura gerada ainda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
