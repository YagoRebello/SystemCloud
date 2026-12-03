@extends('layouts.app')
@section('title', 'Visitas')
@section('subtitle', 'Histórico de visitas registradas')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('visits.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Registrar visita</a>
    </div>

    <form method="GET" class="mb-4 rounded-2xl border border-slate-200 bg-white p-4" data-visit-export-card>
        <h2 class="mb-3 text-sm font-semibold text-slate-800">Exportar relatório semanal</h2>
        <div class="grid gap-3 md:grid-cols-6">
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-medium text-slate-500">Nome</label>
                <input type="text" readonly value="{{ auth()->user()->name }}" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">De</label>
                <input type="date" name="export_from" value="{{ request('export_from', $weekFrom) }}" data-export-from class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Até</label>
                <input type="date" name="export_to" value="{{ request('export_to', $weekTo) }}" data-export-to class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-end gap-2 md:col-span-2">
                <a data-export-excel href="{{ route('visits.export.excel', ['from' => $weekFrom, 'to' => $weekTo]) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white">Excel</a>
                <a data-export-pdf href="{{ route('visits.export.pdf', ['from' => $weekFrom, 'to' => $weekTo]) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">PDF</a>
            </div>
        </div>
    </form>

    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-5">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Status</option>
            @foreach ($visitStatuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
        <a href="{{ route('visits.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600">Limpar</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Observações</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($visits as $visit)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3">{{ $visit->visited_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('customers.show', $visit->customer) }}" class="text-blue-700">{{ $visit->customer->displayName() }}</a>
                        </td>
                        <td class="px-4 py-3"><x-status-badge :status="$visit->status" /></td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $visit->notes ?: '—' }}</td>
                        <td class="px-4 py-3"><a href="{{ route('visits.edit', $visit) }}" class="text-xs text-blue-700">Editar</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhuma visita encontrada.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $visits->links() }}</div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const card = document.querySelector('[data-visit-export-card]');
            if (!card) return;
            const fromInput = card.querySelector('[data-export-from]');
            const toInput = card.querySelector('[data-export-to]');
            const excel = card.querySelector('[data-export-excel]');
            const pdf = card.querySelector('[data-export-pdf]');
            const syncLinks = () => {
                const from = fromInput?.value || '';
                const to = toInput?.value || '';
                const qs = new URLSearchParams({ from, to }).toString();
                if (excel) excel.href = `{{ route('visits.export.excel') }}?${qs}`;
                if (pdf) pdf.href = `{{ route('visits.export.pdf') }}?${qs}`;
            };
            fromInput?.addEventListener('change', syncLinks);
            toInput?.addEventListener('change', syncLinks);
        });
    </script>
@endsection