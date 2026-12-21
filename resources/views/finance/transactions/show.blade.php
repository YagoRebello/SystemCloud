@extends('layouts.app')
@section('title', 'Movimentação')
@section('subtitle', $transaction->description)

@section('content')
    @include('finance.partials.nav')

    <div class="max-w-3xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        <dl class="grid gap-3 sm:grid-cols-2 text-sm">
            <div><dt class="text-slate-500">Data</dt><dd class="font-medium">{{ $transaction->occurred_on->format('d/m/Y') }}</dd></div>
            <div><dt class="text-slate-500">Valor</dt><dd class="font-medium">{{ \App\Support\FinanceMoney::br($transaction->amount_cents) }}</dd></div>
            <div><dt class="text-slate-500">Tipo</dt><dd class="font-medium">{{ $transaction->type->label() }}</dd></div>
            <div><dt class="text-slate-500">Forma</dt><dd class="font-medium">{{ $transaction->payment_method?->label() ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Categoria</dt><dd class="font-medium">{{ $transaction->category?->name ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Conta / cartão</dt><dd class="font-medium">{{ $transaction->account?->name ?? $transaction->card?->name ?? '—' }}</dd></div>
        </dl>
        @if ($transaction->notes)
            <p class="text-sm text-slate-600">{{ $transaction->notes }}</p>
        @endif
        @if ($transaction->invoice)
            <a href="{{ route('finance.invoices.show', $transaction->invoice) }}" class="text-sm text-blue-700">Ver fatura</a>
        @endif
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('finance.transactions.edit', $transaction) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Editar</a>
            <form method="POST" action="{{ route('finance.transactions.destroy', $transaction) }}" onsubmit="return confirm('Excluir esta movimentação?')">
                @csrf
                @method('DELETE')
                <button class="rounded-lg border border-rose-200 px-3 py-2 text-sm text-rose-700">Excluir</button>
            </form>
        </div>
    </div>
@endsection
