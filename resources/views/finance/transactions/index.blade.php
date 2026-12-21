@extends('layouts.app')
@section('title', 'Movimentações')
@section('subtitle', 'Entradas, despesas e lançamentos do financeiro')

@section('content')
    @include('finance.partials.nav')

    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
        <input name="q" value="{{ request('q') }}" placeholder="Buscar" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Todos os tipos</option>
            @foreach ($types as $type)
                <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="date" @selected(request('sort') !== 'amount')>Ordenar por data</option>
            <option value="amount" @selected(request('sort') === 'amount')>Ordenar por valor</option>
        </select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filtrar</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">Descrição</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3 text-right">Valor</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transactions as $transaction)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $transaction->occurred_on->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('finance.transactions.show', $transaction) }}" class="font-medium text-slate-900">{{ $transaction->description }}</a>
                            <div class="text-xs text-slate-500">{{ $transaction->category?->name ?? 'Sem categoria' }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $transaction->type->label() }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\FinanceMoney::br($transaction->amount_cents) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('finance.transactions.edit', $transaction) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhuma movimentação neste filtro.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
@endsection
