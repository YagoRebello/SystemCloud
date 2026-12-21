@extends('layouts.app')
@section('title', $card ? 'Editar cartão' : 'Novo cartão')
@section('subtitle', 'Cartão de crédito')

@section('content')
    @include('finance.partials.nav')

    <form method="POST" action="{{ $card ? route('finance.cards.update', $card) : route('finance.cards.store') }}" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        @csrf
        @if ($card)
            @method('PATCH')
        @endif
        <div>
            <label class="mb-1 block text-sm font-medium">Nome</label>
            <input name="name" value="{{ old('name', $card?->name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Instituição</label>
            <input name="institution" value="{{ old('institution', $card?->institution) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Limite</label>
            <input name="limit" value="{{ old('limit', $card ? \App\Support\FinanceMoney::input($card->limit_cents) : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Dia de fechamento</label>
                <input type="number" min="1" max="31" name="closing_day" value="{{ old('closing_day', $card?->closing_day ?? 6) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Dia de vencimento</label>
                <input type="number" min="1" max="31" name="due_day" value="{{ old('due_day', $card?->due_day ?? 13) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Conta padrão para pagamento</label>
            <select name="payment_account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Nenhuma</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) old('payment_account_id', $card?->payment_account_id) === (string) $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $card?->is_active ?? true))>
            Cartão ativo
        </label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
@endsection
