@extends('layouts.app')
@section('title', $plan ? 'Editar salário' : 'Novo plano salarial')
@section('subtitle', 'Duas datas no mesmo mês, se precisar')

@section('content')
    @include('finance.partials.nav')

    @php
        $advance = $plan?->parts?->firstWhere('is_remainder', false);
        $remainder = $plan?->parts?->firstWhere('is_remainder', true);
    @endphp

    <form method="POST" action="{{ $plan ? route('finance.salary.update', $plan) : route('finance.salary.store') }}" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        @if ($plan)
            @method('PATCH')
        @endif
        <div>
            <label class="mb-1 block text-sm font-medium">Nome</label>
            <input name="name" value="{{ old('name', $plan?->name ?? 'Salário') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Valor mensal</label>
            <input name="monthly_amount" value="{{ old('monthly_amount', $plan ? \App\Support\FinanceMoney::input($plan->monthly_amount_cents) : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Conta de recebimento</label>
            <select name="account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) old('account_id', $plan?->account_id) === (string) $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Categoria</label>
            <select name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Salário</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $plan?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Adiantamento</label>
                <input name="advance_amount" value="{{ old('advance_amount', $advance ? \App\Support\FinanceMoney::input((int) $advance->amount_cents) : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Ex.: 1.200,00">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Dia do adiantamento</label>
                <input type="number" min="1" max="31" name="advance_day" value="{{ old('advance_day', $advance?->day ?? 20) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Dia do restante</label>
            <input type="number" min="1" max="31" name="remainder_day" value="{{ old('remainder_day', $remainder?->day ?? 5) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan?->is_active ?? true))>
            Plano ativo
        </label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
@endsection
