@extends('layouts.app')
@section('title', 'Relatórios financeiros')
@section('subtitle', 'Período, categorias, cartões e reembolsos')

@section('content')
    @include('finance.partials.nav')

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <div>
            <label class="mb-1 block text-xs text-slate-500">De</label>
            <input type="date" name="from" value="{{ $from }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs text-slate-500">Até</label>
            <input type="date" name="to" value="{{ $to }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filtrar</button>
        <a href="{{ route('finance.reports.pdf', ['from' => $from, 'to' => $to]) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">PDF</a>
        <a href="{{ route('finance.reports.excel', ['from' => $from, 'to' => $to]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Excel</a>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="text-sm text-slate-500">Entradas</div><div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($report['income']) }}</div></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="text-sm text-slate-500">Despesas</div><div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($report['expense']) }}</div></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="text-sm text-slate-500">Saldo disponível</div><div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($report['balance']) }}</div></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4"><div class="text-sm text-slate-500">Reserva</div><div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($report['reserved']) }}</div></div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold">Despesas por categoria</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($report['byCategory'] as $label => $amount)
                    <li class="flex justify-between"><span>{{ $label }}</span><span>{{ \App\Support\FinanceMoney::br($amount) }}</span></li>
                @empty
                    <li class="text-slate-500">Sem despesas no período.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold">Despesas por cartão</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($report['byCard'] as $label => $amount)
                    <li class="flex justify-between"><span>{{ $label }}</span><span>{{ \App\Support\FinanceMoney::br($amount) }}</span></li>
                @empty
                    <li class="text-slate-500">Sem compras no cartão neste período.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold">Reembolsos</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($report['reimbursements'] as $item)
                    <li class="flex justify-between"><span>{{ $item->transaction?->description }}</span><span>{{ $item->status->label() }}</span></li>
                @empty
                    <li class="text-slate-500">Nenhum reembolso no período.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold">Faturas</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($report['invoices'] as $invoice)
                    <li class="flex justify-between"><span>{{ $invoice->card?->name }} · {{ $invoice->due_date->format('d/m/Y') }}</span><span>{{ $invoice->status->label() }}</span></li>
                @empty
                    <li class="text-slate-500">Nenhuma fatura com vencimento no período.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
