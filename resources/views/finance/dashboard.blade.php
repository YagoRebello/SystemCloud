@extends('layouts.app')
@section('title', 'Financeiro')
@section('subtitle', 'Controle pessoal do administrador')

@section('content')
    @include('finance.partials.nav')

    <form method="GET" action="{{ route('finance.dashboard') }}" class="mb-4 flex flex-wrap items-end gap-2">
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Mês</label>
            <select name="month" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($month === $m)>{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-slate-500">Ano</label>
            <input type="number" name="year" value="{{ $year }}" class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filtrar</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-200 bg-white p-5">
            <div class="text-sm text-slate-500">Saldo disponível</div>
            <div class="mt-2 text-2xl font-semibold text-emerald-700">{{ \App\Support\FinanceMoney::br($available) }}</div>
        </div>
        <div class="rounded-2xl border border-blue-200 bg-white p-5">
            <div class="text-sm text-slate-500">Entradas do mês</div>
            <div class="mt-2 text-2xl font-semibold text-blue-700">{{ \App\Support\FinanceMoney::br($income) }}</div>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-white p-5">
            <div class="text-sm text-slate-500">Despesas do mês</div>
            <div class="mt-2 text-2xl font-semibold text-rose-700">{{ \App\Support\FinanceMoney::br($expense) }}</div>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-white p-5">
            <div class="text-sm text-slate-500">Comprometido em faturas</div>
            <div class="mt-2 text-2xl font-semibold text-amber-700">{{ \App\Support\FinanceMoney::br($committed) }}</div>
            <div class="mt-1 text-xs text-slate-500">Limite dos cartões: {{ \App\Support\FinanceMoney::br($creditLimit) }}</div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="text-sm text-slate-500">Próxima fatura</div>
            @if ($nextInvoice)
                <div class="mt-2 font-semibold text-slate-900">{{ $nextInvoice->card?->name }}</div>
                <div class="text-sm text-slate-600">Vence {{ $nextInvoice->due_date->format('d/m/Y') }} · {{ \App\Support\FinanceMoney::br($nextInvoice->pendingCents()) }}</div>
                <a href="{{ route('finance.invoices.show', $nextInvoice) }}" class="mt-2 inline-block text-sm text-blue-700">Ver fatura</a>
            @else
                <div class="mt-2 text-sm text-slate-500">Nenhuma fatura pendente.</div>
            @endif
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="text-sm text-slate-500">Reembolsos pendentes</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ \App\Support\FinanceMoney::br($pendingReimbursements) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="text-sm text-slate-500">Reserva acumulada</div>
            <div class="mt-2 text-2xl font-semibold text-slate-900">{{ \App\Support\FinanceMoney::br($reserved) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="text-sm text-slate-500">Meta mensal</div>
            <div class="mt-2 text-lg font-semibold text-slate-900">{{ \App\Support\FinanceMoney::br($goalSaved) }} / {{ \App\Support\FinanceMoney::br($goalTarget) }}</div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full bg-emerald-500" style="width: {{ $goalPercent }}%"></div>
            </div>
            <div class="mt-1 text-xs text-slate-500">{{ $goalPercent }}% da meta</div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Entradas vs despesas</h2>
            @php
                $maxBar = max(1, collect($history)->max(fn ($row) => max($row['income'], $row['expense'])));
            @endphp
            <div class="mt-4 space-y-3">
                @foreach ($history as $row)
                    <div>
                        <div class="mb-1 flex justify-between text-xs text-slate-500">
                            <span>{{ $row['label'] }}</span>
                            <span>{{ \App\Support\FinanceMoney::br($row['income']) }} / {{ \App\Support\FinanceMoney::br($row['expense']) }}</span>
                        </div>
                        <div class="flex h-3 gap-1">
                            <div class="rounded bg-blue-500" style="width: {{ (int) round(($row['income'] / $maxBar) * 100) }}%"></div>
                            <div class="rounded bg-rose-500" style="width: {{ (int) round(($row['expense'] / $maxBar) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Evolução do saldo</h2>
            @php
                $maxBalance = max(1, collect($history)->max(fn ($row) => abs($row['balance'])));
            @endphp
            <svg viewBox="0 0 320 120" class="mt-4 h-32 w-full text-emerald-600">
                @php
                    $points = collect($history)->values()->map(function ($row, $index) use ($history, $maxBalance) {
                        $x = count($history) > 1 ? ($index / (count($history) - 1)) * 300 + 10 : 160;
                        $y = 110 - ((max($row['balance'], 0) / $maxBalance) * 90);
                        return $x.','.$y;
                    })->implode(' ');
                @endphp
                <polyline fill="none" stroke="currentColor" stroke-width="3" points="{{ $points }}" />
            </svg>
            <div class="mt-2 flex justify-between text-xs text-slate-500">
                @foreach ($history as $row)
                    <span>{{ $row['label'] }}</span>
                @endforeach
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Contas a vencer</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($upcoming as $item)
                    <li class="flex justify-between py-2">
                        <span>{{ $item->name }} · dia {{ $item->due_day }}</span>
                        <span>{{ \App\Support\FinanceMoney::br($item->amount_cents) }}</span>
                    </li>
                @empty
                    <li class="py-4 text-slate-500">Nenhuma despesa fixa cadastrada.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Reembolsos em aberto</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($pendingReimbursementItems as $item)
                    <li class="flex justify-between py-2">
                        <span>{{ $item->transaction?->description ?? 'Despesa' }}</span>
                        <span>{{ \App\Support\FinanceMoney::br($item->pendingCents()) }}</span>
                    </li>
                @empty
                    <li class="py-4 text-slate-500">Nenhum reembolso pendente.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
