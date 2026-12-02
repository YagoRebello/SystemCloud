@extends('layouts.app')
@section('title', 'Clientes')
@section('subtitle', 'Cadastro, pesquisa e filtros')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('customers.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Novo cliente</a>
        <a href="{{ route('imports.excel.create') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm">Importar Excel</a>
        <a href="{{ route('imports.kml.create') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm">Importar KML</a>
        @if (request()->boolean('without_location'))
            <a href="{{ route('geocode.batch') }}" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm text-amber-900">Geocodificar em lote</a>
        @endif
    </div>

    <form class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-6" method="GET">
        @if (request()->boolean('without_location'))
            <input type="hidden" name="without_location" value="1">
        @endif
        <input name="q" value="{{ request('q') }}" placeholder="Código, nome, CNPJ ou endereço" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select name="city" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Cidade</option>
            @foreach ($cities as $city)
                <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
            @endforeach
        </select>
        <select name="neighborhood" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Bairro</option>
            @foreach ($neighborhoods as $neighborhood)
                <option value="{{ $neighborhood }}" @selected(request('neighborhood') === $neighborhood)>{{ $neighborhood }}</option>
            @endforeach
        </select>
        <select name="region" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Região</option>
            @foreach ($regions as $region)
                <option value="{{ $region }}" @selected(request('region') === $region)>{{ $region }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="visit_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Visita</option>
            @foreach ($visitStatuses as $status)
                <option value="{{ $status->value }}" @selected(request('visit_status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <div class="md:col-span-6 flex gap-2">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
            <a href="{{ route('customers.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600">Limpar</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Cidade</th>
                        <th class="px-4 py-3">Bairro</th>
                        <th class="px-4 py-3">Vendedor</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Localização</th>
                        <th class="px-4 py-3">Visita</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr class="border-t border-slate-100 hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs">{{ $customer->code ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('customers.show', $customer) }}" class="font-medium text-blue-700">{{ $customer->displayName() }}</a>
                                <div class="text-xs text-slate-500">{{ $customer->cnpj }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $customer->city ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $customer->neighborhood ?: '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $customer->seller_name ?: '—' }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$customer->status" /></td>
                            <td class="px-4 py-3 text-xs">{{ $customer->hasCoordinates() ? 'No mapa' : 'Pendente' }}</td>
                            <td class="px-4 py-3"><x-status-badge :status="$customer->visit_status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">Nenhum cliente cadastrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $customers->links() }}</div>
    </div>
@endsection
