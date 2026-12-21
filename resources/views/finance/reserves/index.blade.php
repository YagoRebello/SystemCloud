@extends('layouts.app')
@section('title', 'Reservas')
@section('subtitle', 'Valores separados e meta mensal')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="text-sm text-slate-500">Total reservado</div>
            <div class="mt-1 text-2xl font-semibold">{{ \App\Support\FinanceMoney::br($reservedTotal) }}</div>
        </div>
        <form method="POST" action="{{ route('finance.reserves.goal') }}" class="rounded-2xl border border-slate-200 bg-white p-5">
            @csrf
            <div class="text-sm font-semibold">Meta mensal</div>
            <input type="hidden" name="name" value="{{ $goal?->name ?? 'Meta mensal' }}">
            <input name="monthly_target" value="{{ \App\Support\FinanceMoney::input($goal?->monthly_target_cents ?? 100000) }}" class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="mt-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Atualizar meta</button>
        </form>
    </div>

    <form method="POST" action="{{ route('finance.reserves.store') }}" class="mb-6 grid max-w-3xl gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        @csrf
        <input type="hidden" name="is_active" value="1">
        <input name="name" placeholder="Nome da reserva" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input name="purpose" placeholder="Objetivo" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input name="target" placeholder="Meta da reserva" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Criar reserva</button>
    </form>

    <div class="space-y-4">
        @forelse ($reserves as $reserve)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap justify-between gap-2">
                    <div>
                        <div class="font-semibold">{{ $reserve->name }}</div>
                        <div class="text-sm text-slate-500">{{ $reserve->purpose }}</div>
                    </div>
                    <div class="text-right">
                        <div class="font-semibold">{{ \App\Support\FinanceMoney::br($balances[$reserve->id] ?? 0) }}</div>
                        @if ($reserve->target_cents)
                            <div class="text-xs text-slate-500">Meta {{ \App\Support\FinanceMoney::br($reserve->target_cents) }}</div>
                        @endif
                    </div>
                </div>
                <form method="POST" action="{{ route('finance.reserves.move', $reserve) }}" class="mt-4 grid gap-2 sm:grid-cols-5">
                    @csrf
                    <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="deposit">Depósito</option>
                        <option value="withdrawal">Retirada</option>
                    </select>
                    <select name="account_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                    <input name="amount" placeholder="Valor" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <input type="date" name="occurred_on" value="{{ now('America/Sao_Paulo')->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Movimentar</button>
                </form>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">Nenhuma reserva criada.</div>
        @endforelse
    </div>
@endsection
