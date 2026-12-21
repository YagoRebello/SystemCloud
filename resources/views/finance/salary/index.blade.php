@extends('layouts.app')
@section('title', 'Receitas')
@section('subtitle', 'Salário e planejamento mensal')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('finance.salary.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Novo plano salarial</a>
        <a href="{{ route('finance.recurrences.index', ['kind' => 'income']) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Receitas recorrentes</a>
        <a href="{{ route('finance.transactions.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Entrada extra</a>
    </div>

    <div class="space-y-3">
        @forelse ($plans as $plan)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $plan->name }}</div>
                        <div class="text-sm text-slate-600">{{ \App\Support\FinanceMoney::br($plan->monthly_amount_cents) }} por mês</div>
                    </div>
                    <a href="{{ route('finance.salary.edit', $plan) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Editar</a>
                </div>
                <ul class="mt-3 text-sm text-slate-600">
                    @foreach ($plan->parts as $part)
                        <li>Dia {{ $part->day }} · {{ $part->label }} · {{ $part->is_remainder ? 'restante' : \App\Support\FinanceMoney::br((int) $part->amount_cents) }}</li>
                    @endforeach
                </ul>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">Nenhum plano salarial cadastrado.</div>
        @endforelse
    </div>
@endsection
