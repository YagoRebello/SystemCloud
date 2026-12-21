@extends('layouts.app')
@section('title', $account ? 'Editar conta' : 'Nova conta')
@section('subtitle', 'Contas bancárias e dinheiro')

@section('content')
    @include('finance.partials.nav')

    <form method="POST" action="{{ $account ? route('finance.accounts.update', $account) : route('finance.accounts.store') }}" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        @if ($account)
            @method('PATCH')
        @endif
        <div>
            <label class="mb-1 block text-sm font-medium">Nome</label>
            <input name="name" value="{{ old('name', $account?->name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Instituição</label>
            <input name="institution" value="{{ old('institution', $account?->institution) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Tipo</label>
            <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type', $account?->type?->value) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Saldo inicial</label>
            <input name="opening_balance" value="{{ old('opening_balance', $account ? \App\Support\FinanceMoney::input($account->opening_balance_cents) : '0,00') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Data do saldo inicial</label>
            <input type="date" name="opening_balance_on" value="{{ old('opening_balance_on', $account?->opening_balance_on?->toDateString() ?? now('America/Sao_Paulo')->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account?->is_active ?? true))>
            Conta ativa
        </label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
@endsection
