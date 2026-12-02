@extends('layouts.app')
@section('title', 'Visitas')
@section('subtitle', 'Histórico de visitas registradas')

@section('content')
    <div class="mb-4">
        <a href="{{ route('visits.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Registrar visita</a>
    </div>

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
@endsection