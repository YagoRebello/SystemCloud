@extends('layouts.app')
@php
    use App\Support\VisitMarketShares;
    use App\Support\VisitReportRow;

    $customer = $visit->customer;
@endphp
@section('title', 'Visita')
@section('subtitle', $customer->displayName())

@section('content')
    <div class="max-w-3xl space-y-4">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('visits.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Voltar</a>
            @if ($canEdit)
                <a href="{{ route('visits.edit', $visit) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Editar visita</a>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm">
            <dl class="grid gap-4 md:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-500">Data</dt>
                    <dd>{{ VisitReportRow::visitDate($visit) }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Código</dt>
                    <dd class="font-mono">{{ $customer->code ?: '—' }}</dd>
                </div>
                <div class="md:col-span-2">
                    <dt class="text-xs font-medium text-slate-500">PDV visitado</dt>
                    <dd>{{ $customer->displayName() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Cidade</dt>
                    <dd>{{ $customer->city ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Contato</dt>
                    <dd>{{ $customer->contact_name ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Quem atende</dt>
                    <dd>{{ VisitReportRow::quemAtende($customer) ?: ($visit->attended_by ?: '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-500">Status</dt>
                    <dd><x-status-badge :status="$visit->status" /></dd>
                </div>
                @if ($visit->skip_reason)
                    <div class="md:col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Motivo (não visitado)</dt>
                        <dd>{{ $visit->skip_reason }}</dd>
                    </div>
                @endif
            </dl>

            <h3 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wide text-slate-500">Escapamentos (%)</h3>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach (VisitMarketShares::EXHAUST_LABELS as $key => $label)
                    @php $value = VisitMarketShares::shareValue($visit->exhaust_shares, $key); @endphp
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs">
                        <span class="text-slate-500">{{ $label }}:</span>
                        <span class="font-medium">{{ $value !== null ? number_format($value, 2, ',', '.').'%' : '—' }}</span>
                    </div>
                @endforeach
            </div>

            <h3 class="mb-2 mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Catalisador (%)</h3>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach (VisitMarketShares::CATALYST_LABELS as $key => $label)
                    @php $value = VisitMarketShares::shareValue($visit->catalyst_shares, $key); @endphp
                    <div class="rounded-lg bg-slate-50 px-3 py-2 text-xs">
                        <span class="text-slate-500">{{ $label }}:</span>
                        <span class="font-medium">{{ $value !== null ? number_format($value, 2, ',', '.').'%' : '—' }}</span>
                    </div>
                @endforeach
            </div>

            <h3 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wide text-slate-500">Observações</h3>
            <div class="whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-sm text-slate-800">{{ $visit->notes ?: '—' }}</div>
        </div>

        @if ($canComment)
            <form method="POST" action="{{ route('visits.comment', $visit) }}" class="rounded-2xl border border-slate-200 bg-white p-5">
                @csrf
                @method('PATCH')
                <label class="mb-2 block text-sm font-semibold text-slate-800">Novo comentário</label>
                <textarea name="comment" rows="4" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Digite seu comentário...">{{ old('comment') }}</textarea>
                @error('comment') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                <button class="mt-3 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Adicionar comentário</button>
            </form>
        @endif
    </div>
@endsection