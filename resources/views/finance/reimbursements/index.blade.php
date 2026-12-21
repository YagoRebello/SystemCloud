@extends('layouts.app')
@section('title', 'Reembolsos')
@section('subtitle', 'Valores a receber da empresa')

@section('content')
    @include('finance.partials.nav')

    <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-sm text-slate-500">Total a receber</div>
        <div class="mt-1 text-2xl font-semibold">{{ \App\Support\FinanceMoney::br($pendingTotal) }}</div>
    </div>

    <div class="space-y-4">
        @forelse ($reimbursements as $reimbursement)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap justify-between gap-2">
                    <div>
                        <div class="font-semibold">{{ $reimbursement->transaction?->description ?? 'Despesa' }}</div>
                        <div class="text-sm text-slate-500">{{ $reimbursement->status->label() }} · {{ $reimbursement->kind->label() }}</div>
                    </div>
                    <div class="text-right text-sm">
                        <div>Previsto {{ \App\Support\FinanceMoney::br($reimbursement->expected_cents) }}</div>
                        <div>Recebido {{ \App\Support\FinanceMoney::br($reimbursement->received_cents) }}</div>
                        <div class="font-medium">Pendente {{ \App\Support\FinanceMoney::br($reimbursement->pendingCents()) }}</div>
                    </div>
                </div>

                @if ($reimbursement->pendingCents() > 0)
                    <form method="POST" action="{{ route('finance.reimbursements.receive', $reimbursement) }}" class="mt-4 grid gap-2 sm:grid-cols-4">
                        @csrf
                        <select name="account_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        <input name="amount" value="{{ \App\Support\FinanceMoney::input($reimbursement->pendingCents()) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input type="date" name="received_on" value="{{ now('America/Sao_Paulo')->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Registrar recebimento</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('finance.reimbursements.attach', $reimbursement) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="file" name="attachment" class="text-sm">
                    <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Anexar comprovante</button>
                    @if ($reimbursement->attachment_path)
                        <a href="{{ route('finance.reimbursements.download', $reimbursement) }}" class="text-sm text-blue-700">Baixar anexo</a>
                    @endif
                </form>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-500">Nenhum reembolso cadastrado.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $reimbursements->links() }}</div>
@endsection
