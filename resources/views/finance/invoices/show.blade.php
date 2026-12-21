@extends('layouts.app')
@section('title', 'Fatura')
@section('subtitle', $invoice->card?->name)

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-sm text-slate-500">Total</div>
            <div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($invoice->total_cents) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-sm text-slate-500">Pago</div>
            <div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($invoice->paid_cents) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <div class="text-sm text-slate-500">Pendente · {{ $invoice->status->label() }}</div>
            <div class="text-xl font-semibold">{{ \App\Support\FinanceMoney::br($invoice->pendingCents()) }}</div>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">Descrição</th>
                    <th class="px-4 py-3 text-right">Valor</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($invoice->transactions as $transaction)
                    <tr>
                        <td class="px-4 py-3">{{ $transaction->occurred_on->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $transaction->description }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\FinanceMoney::br($transaction->amount_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">Nenhuma compra nesta fatura.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($invoice->pendingCents() > 0)
        <form method="POST" action="{{ route('finance.invoices.pay', $invoice) }}" class="mt-6 grid max-w-2xl gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
            @csrf
            <h2 class="sm:col-span-2 text-sm font-semibold">Pagar fatura</h2>
            <select name="account_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected($invoice->card?->payment_account_id === $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>
            <input name="amount" value="{{ \App\Support\FinanceMoney::input($invoice->pendingCents()) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input type="date" name="paid_on" value="{{ now('America/Sao_Paulo')->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Registrar pagamento</button>
        </form>
    @endif
@endsection
