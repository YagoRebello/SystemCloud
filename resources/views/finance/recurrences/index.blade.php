@extends('layouts.app')
@section('title', $kind->value === 'income' ? 'Receitas recorrentes' : 'Despesas fixas')
@section('subtitle', 'Geração automática no mês, sem duplicar')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('finance.recurrences.create', ['kind' => $kind->value]) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Nova recorrência</a>
        <a href="{{ route('finance.recurrences.index', ['kind' => 'expense']) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Despesas</a>
        <a href="{{ route('finance.recurrences.index', ['kind' => 'income']) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Receitas</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Dia</th>
                    <th class="px-4 py-3">Pagamento</th>
                    <th class="px-4 py-3 text-right">Valor</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($recurrences as $recurrence)
                    <tr>
                        <td class="px-4 py-3">{{ $recurrence->name }}</td>
                        <td class="px-4 py-3">{{ $recurrence->due_day }}</td>
                        <td class="px-4 py-3">{{ $recurrence->payment_method->label() }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\FinanceMoney::br($recurrence->amount_cents) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('finance.recurrences.edit', $recurrence) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhuma recorrência cadastrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
