@extends('layouts.app')
@section('title', 'Cartões')
@section('subtitle', 'Limites, fechamento e faturas')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4">
        <a href="{{ route('finance.cards.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Novo cartão</a>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($cards as $card)
            <a href="{{ route('finance.cards.show', $card) }}" class="rounded-2xl border border-slate-200 bg-white p-5 hover:border-blue-200">
                <div class="text-sm text-slate-500">{{ $card->institution }}</div>
                <div class="mt-1 text-lg font-semibold text-slate-900">{{ $card->name }}</div>
                <div class="mt-2 text-sm text-slate-600">Limite {{ \App\Support\FinanceMoney::br($card->limit_cents) }}</div>
                <div class="text-sm text-slate-600">Fecha dia {{ $card->closing_day }} · vence dia {{ $card->due_day }}</div>
            </a>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500 md:col-span-2">Nenhum cartão cadastrado.</div>
        @endforelse
    </div>
@endsection
