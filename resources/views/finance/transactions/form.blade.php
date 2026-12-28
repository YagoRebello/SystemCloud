@extends('layouts.app')
@section('title', $transaction ? 'Editar movimentação' : 'Novo lançamento')
@section('subtitle', 'Formulário rápido para celular')

@section('content')
    @include('finance.partials.nav')

    @php
        $selectedAccountId = old('account_id', $transaction?->account_id ?? ($accounts->count() === 1 ? $accounts->first()->id : null));
        $selectedCardId = old('card_id', $transaction?->card_id ?? ($cards->count() === 1 ? $cards->first()->id : null));
    @endphp

    @if ($accounts->isEmpty())
        <div class="mb-4 max-w-3xl rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Cadastre uma conta para lançar despesas em PIX, débito, dinheiro, boleto ou transferência.
            <a href="{{ route('finance.accounts.create') }}" class="font-medium underline">Nova conta</a>
        </div>
    @endif

    <form method="POST" action="{{ $transaction ? route('finance.transactions.update', $transaction) : route('finance.transactions.store') }}" class="max-w-3xl space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
        @csrf
        @if ($transaction)
            @method('PATCH')
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Tipo</label>
                <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="expense" @selected(old('type', $transaction?->type?->value ?? 'expense') === 'expense')>Despesa</option>
                    <option value="income" @selected(old('type', $transaction?->type?->value) === 'income')>Entrada</option>
                </select>
                @error('type')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Valor</label>
                <input name="amount" value="{{ old('amount', $transaction ? \App\Support\FinanceMoney::input($transaction->amount_cents) : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="0,00" required>
                @error('amount_cents')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Descrição</label>
                <input name="description" value="{{ old('description', $transaction?->description) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                @error('description')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Data</label>
                <input type="date" name="occurred_on" value="{{ old('occurred_on', $transaction?->occurred_on?->toDateString() ?? now('America/Sao_Paulo')->toDateString()) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                @error('occurred_on')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Forma de pagamento</label>
                <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($methods as $method)
                        <option value="{{ $method->value }}" @selected(old('payment_method', $transaction?->payment_method?->value ?? 'pix') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
                @error('payment_method')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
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
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $transaction?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Origem da receita</label>
                <select name="income_source" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Não se aplica</option>
                    @foreach ($sources as $source)
                        <option value="{{ $source->value }}" @selected(old('income_source', $transaction?->income_source?->value) === $source->value)>{{ $source->label() }}</option>
                    @endforeach
                </select>
                @error('income_source')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Parcelas</label>
                <input type="number" min="1" max="48" name="installments" value="{{ old('installments', $transaction?->installment_count ?? 1) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('installments')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Reembolso</label>
                <select name="reimbursement_kind" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($reimbursementKinds as $kind)
                        <option value="{{ $kind->value }}" @selected(old('reimbursement_kind', 'none') === $kind->value)>{{ $kind->label() }}</option>
                    @endforeach
                </select>
                @error('reimbursement_kind')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Valor previsto do reembolso</label>
                <input name="reimbursement_expected" value="{{ old('reimbursement_expected') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="0,00">
                @error('reimbursement_expected_cents')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Previsão de recebimento</label>
                <input type="date" name="reimbursement_expected_on" value="{{ old('reimbursement_expected_on') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('reimbursement_expected_on')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Observações</label>
                <textarea name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes', $transaction?->notes) }}</textarea>
                @error('notes')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
        </div>

        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>

    @include('finance.partials.payment-required-script')
@endsection
