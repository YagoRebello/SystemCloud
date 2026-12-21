@extends('layouts.app')
@section('title', 'Contas')
@section('subtitle', 'Saldos e transferências')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4">
        <a href="{{ route('finance.accounts.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Nova conta</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Conta</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3 text-right">Saldo</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($accounts as $account)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $account->name }}</div>
                            <div class="text-xs text-slate-500">{{ $account->institution }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $account->type->label() }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\FinanceMoney::br($balances[$account->id] ?? 0) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('finance.accounts.edit', $account) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Editar</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Nenhuma conta cadastrada.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($accounts->count() >= 2)
        <form method="POST" action="{{ route('finance.accounts.transfer') }}" class="mt-6 grid max-w-3xl gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
            @csrf
            <h2 class="sm:col-span-2 text-sm font-semibold">Transferir entre contas</h2>
            <select name="from_account_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}">De: {{ $account->name }}</option>
                @endforeach
            </select>
            <select name="to_account_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}">Para: {{ $account->name }}</option>
                @endforeach
            </select>
            <input name="amount" placeholder="Valor" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="date" name="occurred_on" value="{{ now('America/Sao_Paulo')->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="description" placeholder="Descrição" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Transferir</button>
        </form>
    @endif
@endsection
