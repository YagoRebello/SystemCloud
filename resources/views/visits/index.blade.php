@extends('layouts.app')
@php
    use App\Support\VisitReportRow;
    $isAdmin = auth()->user()->isAdmin();
@endphp
@section('title', 'Visitas')
@section('subtitle', $isAdmin ? 'Histórico de visitas registradas' : 'Consulta de visitas (relatório)')

@section('content')
<div class="min-w-0 w-full" @if ($isAdmin) data-visits-index
        data-export-ids-url="{{ route('visits.export.ids') }}"
        data-export-excel-url="{{ route('visits.export.excel') }}"
        data-export-pdf-url="{{ route('visits.export.pdf') }}"
    @endif>
    @if ($isAdmin)
        <div class="mb-4 flex flex-wrap gap-2">
            <a href="{{ route('visits.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Registrar visita</a>
        </div>

        <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">Exportar relatório semanal</h2>
            <div class="grid gap-3 md:grid-cols-6">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-medium text-slate-500">Nome</label>
                    <input type="text" readonly value="{{ auth()->user()->name }}" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">De</label>
                    <input type="date" value="{{ request('export_from', $weekFrom) }}" data-export-from class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Até</label>
                    <input type="date" value="{{ request('export_to', $weekTo) }}" data-export-to class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="flex flex-wrap items-end gap-2 md:col-span-2">
                    <button type="button" data-select-all-period class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">Selecionar todas no período</button>
                    <button type="button" data-clear-selection class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-600">Limpar</button>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500" data-selection-count>Nenhuma visita selecionada para exportar.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('visits.export.excel') }}" data-export-form="excel" target="_blank" class="inline">
                    @csrf
                    <input type="hidden" name="from" data-export-form-from value="{{ $weekFrom }}">
                    <input type="hidden" name="to" data-export-form-to value="{{ $weekTo }}">
                    <div data-visit-id-inputs></div>
                    <button type="submit" disabled data-export-excel class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-50">Excel</button>
                </form>
                <form method="POST" action="{{ route('visits.export.pdf') }}" data-export-form="pdf" target="_blank" class="inline">
                    @csrf
                    <input type="hidden" name="from" data-export-form-from value="{{ $weekFrom }}">
                    <input type="hidden" name="to" data-export-form-to value="{{ $weekTo }}">
                    <div data-visit-id-inputs></div>
                    <button type="submit" disabled data-export-pdf class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white disabled:cursor-not-allowed disabled:opacity-50">PDF</button>
                </form>
            </div>
        </div>
    @endif

    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-6">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Status</option>
            @foreach ($visitStatuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input type="text" name="customer_code" value="{{ request('customer_code') }}" placeholder="Código do cliente" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
        <a href="{{ route('visits.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600">Limpar</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        @if ($isAdmin)
                            <th class="w-10 px-2 py-2 sm:px-4 sm:py-3"></th>
                        @endif
                        <th class="px-2 py-2 sm:px-4 sm:py-3">Data</th>
                        <th class="px-2 py-2 sm:px-4 sm:py-3">Código</th>
                        <th class="px-2 py-2 sm:px-4 sm:py-3">PDV</th>
                        @unless ($isAdmin)
                            <th class="hidden px-2 py-2 lg:table-cell sm:px-4 sm:py-3">Cidade</th>
                            <th class="hidden px-2 py-2 md:table-cell sm:px-4 sm:py-3">Contato</th>
                            <th class="hidden px-2 py-2 xl:table-cell sm:px-4 sm:py-3">Quem atende</th>
                        @endunless
                        <th class="px-2 py-2 sm:px-4 sm:py-3">Status</th>
                        <th class="hidden px-2 py-2 md:table-cell sm:px-4 sm:py-3">Observações</th>
                        <th class="px-2 py-2 sm:px-4 sm:py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visits as $visit)
                        <tr class="border-t border-slate-100 {{ $isAdmin && (int) request('highlight') === $visit->id ? 'bg-amber-50 ring-1 ring-inset ring-amber-200' : '' }}" @if ($isAdmin) data-visit-row data-visit-id="{{ $visit->id }}" @if ((int) request('highlight') === $visit->id) data-visit-highlight @endif @endif>
                            @if ($isAdmin)
                                <td class="px-2 py-2 sm:px-4 sm:py-3">
                                    <input type="checkbox" class="rounded border-slate-300" data-visit-select value="{{ $visit->id }}" aria-label="Selecionar visita">
                                </td>
                            @endif
                            <td class="whitespace-nowrap px-2 py-2 sm:px-4 sm:py-3">
                                <time data-visit-datetime data-utc="{{ $visit->visited_at->toIso8601String() }}">{{ $visit->visited_at->toIso8601String() }}</time>
                            </td>
                            <td class="px-2 py-2 font-mono text-xs text-slate-700 sm:px-4 sm:py-3">{{ $visit->customer->code ?: '—' }}</td>
                            <td class="px-2 py-2 sm:px-4 sm:py-3">
                                @if ($isAdmin)
                                    <a href="{{ route('customers.show', $visit->customer) }}" class="text-blue-700">{{ $visit->customer->displayName() }}</a>
                                @else
                                    <span class="text-slate-800">{{ $visit->customer->displayName() }}</span>
                                @endif
                            </td>
                            @unless ($isAdmin)
                                <td class="hidden px-2 py-2 lg:table-cell sm:px-4 sm:py-3">{{ $visit->customer->city ?: '—' }}</td>
                                <td class="hidden px-2 py-2 md:table-cell sm:px-4 sm:py-3">{{ $visit->customer->contact_name ?: '—' }}</td>
                                <td class="hidden px-2 py-2 xl:table-cell sm:px-4 sm:py-3">{{ VisitReportRow::quemAtende($visit->customer) ?: '—' }}</td>
                            @endunless
                            <td class="px-2 py-2 sm:px-4 sm:py-3"><x-status-badge :status="$visit->status" /></td>
                            <td class="hidden px-2 py-2 text-xs text-slate-600 md:table-cell sm:px-4 sm:py-3">{{ \Illuminate\Support\Str::limit($visit->notes, 60) ?: '—' }}</td>
                            <td class="px-2 py-2 sm:px-4 sm:py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isAdmin)
                                        <a href="{{ route('visits.edit', ['visit' => $visit] + request()->only(['status', 'from', 'to', 'customer_code', 'page'])) }}" class="py-1 text-xs text-blue-700">Editar</a>
                                        @if ($visit->user_id === auth()->id())
                                            <form method="POST" action="{{ route('visits.destroy', $visit) }}" onsubmit="return confirm('Excluir esta visita?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="py-1 text-xs text-rose-600">Apagar</button>
                                            </form>
                                        @endif
                                    @else
                                        <a href="{{ route('visits.show', $visit) }}" class="py-1 text-xs font-medium text-blue-700">Ver / Comentar</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isAdmin ? 7 : 9 }}" class="px-4 py-8 text-center text-slate-500">Nenhuma visita encontrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $visits->links() }}</div>
    </div>
</div>
@endsection

@if ($isAdmin)
    @push('scripts')
        @vite('resources/js/visits-index.js')
    @endpush
@else
    @push('scripts')
        <script>
            document.querySelectorAll('[data-visit-datetime]').forEach((el) => {
                const iso = el.dataset.utc;
                if (!iso) return;
                const date = new Date(iso);
                if (!Number.isNaN(date.getTime())) {
                    el.textContent = date.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                }
            });
        </script>
    @endpush
@endif