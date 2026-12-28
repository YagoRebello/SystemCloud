@extends('layouts.app')
@section('title', $recurrence ? 'Editar recorrência' : 'Nova recorrência')
@section('subtitle', 'Receita ou despesa fixa')

@section('content')
    @include('finance.partials.nav')

    @php
        $selectedAccountId = old('account_id', $recurrence?->account_id ?? ($accounts->count() === 1 ? $accounts->first()->id : null));
        $selectedCardId = old('card_id', $recurrence?->card_id ?? ($cards->count() === 1 ? $cards->first()->id : null));
    @endphp

    @if ($accounts->isEmpty())
        <div class="mb-4 max-w-2xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Cadastre uma conta para lançar recorrências em PIX, débito, dinheiro, boleto ou transferência.
            <a href="{{ route('finance.accounts.create') }}" class="font-medium underline">Nova conta</a>
        </div>
    @endif

    <form method="POST" action="{{ $recurrence ? route('finance.recurrences.update', $recurrence) : route('finance.recurrences.store') }}" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        @if ($recurrence)
            @method('PATCH')
        @endif
        <input type="hidden" name="kind" value="{{ old('kind', $recurrence?->kind?->value ?? $kind) }}">
        <div>
            <label class="mb-1 block text-sm font-medium">Nome</label>
            <input name="name" value="{{ old('name', $recurrence?->name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Valor</label>
            <input name="amount" value="{{ old('amount', $recurrence ? \App\Support\FinanceMoney::input($recurrence->amount_cents) : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Dia</label>
                <input type="number" min="1" max="31" name="due_day" value="{{ old('due_day', $recurrence?->due_day ?? 10) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Frequência</label>
                <select name="frequency" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($frequencies as $frequency)
                        <option value="{{ $frequency->value }}" @selected(old('frequency', $recurrence?->frequency?->value ?? 'monthly') === $frequency->value)>{{ $frequency->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Forma de pagamento</label>
            <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($methods as $method)
                    <option value="{{ $method->value }}" @selected(old('payment_method', $recurrence?->payment_method?->value ?? 'pix') === $method->value)>{{ $method->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Conta</label>
            <select name="account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Selecione</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) $selectedAccountId === (string) $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
            @error('account_id')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Cartão</label>
            <select name="card_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Selecione</option>
                @foreach ($cards as $card)
                    <option value="{{ $card->id }}" @selected((string) $selectedCardId === (string) $card->id)>{{ $card->name }}</option>
                @endforeach
            </select>
            @error('card_id')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Categoria</label>
            <select name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Sem categoria</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $recurrence?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Origem da receita</label>
            <select name="income_source" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Não se aplica</option>
                @foreach ($sources as $source)
                    <option value="{{ $source->value }}" @selected(old('income_source', $recurrence?->income_source?->value) === $source->value)>{{ $source->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Início</label>
                <input type="date" name="starts_on" value="{{ old('starts_on', $recurrence?->starts_on?->toDateString() ?? now('America/Sao_Paulo')->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Fim</label>
                <input type="date" name="ends_on" value="{{ old('ends_on', $recurrence?->ends_on?->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $recurrence?->is_active ?? true))>
            Ativa
        </label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>

    @include('finance.partials.payment-required-script')
@endsection
