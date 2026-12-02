@extends('layouts.app')
@section('title', 'Pontos KML importados')
@section('subtitle', 'Visualize e vincule placemarks do mapa')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('imports.kml.create') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2">Importar outro KML</a>
        <a href="{{ route('map.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2">Mapa de clientes</a>
    </div>

    <p class="mb-4 text-sm text-slate-600">
        <strong>{{ number_format($totals['all'], 0, ',', '.') }}</strong> pontos no total ·
        <strong>{{ number_format($totals['linked'], 0, ',', '.') }}</strong> vinculados ·
        <strong>{{ number_format($totals['unlinked'], 0, ',', '.') }}</strong> sem vínculo
    </p>

    @if (request('source'))
        <form method="POST" action="{{ route('map-points.destroy-by-source') }}" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" onsubmit="return confirm('Remover TODOS os pontos do arquivo {{ request('source') }}? Clientes vinculados podem perder coordenadas no mapa.')">
            @csrf
            @method('DELETE')
            <input type="hidden" name="source" value="{{ request('source') }}">
            <p class="mb-2">Filtrando por <strong>{{ request('source') }}</strong> — remover toda esta importação KML do banco.</p>
            <button type="submit" class="rounded-lg bg-rose-700 px-3 py-2 text-xs font-medium text-white">Remover pontos deste KML</button>
        </form>
    @endif

    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-5">
        <input name="q" value="{{ request('q') }}" placeholder="Buscar nome ou pasta" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select name="source" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Arquivo KML</option>
            @foreach ($sources as $source)
                <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
            @endforeach
        </select>
        <select name="link_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Vínculo</option>
            <option value="linked" @selected(request('link_status') === 'linked')>Vinculados</option>
            <option value="unlinked" @selected(request('link_status') === 'unlinked')>Sem vínculo</option>
        </select>
        <div class="flex gap-2">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
            <a href="{{ route('map-points.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Limpar</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Ponto</th>
                    <th class="px-4 py-3">Arquivo / pasta</th>
                    <th class="px-4 py-3">Coordenadas</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3 w-24"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($points as $point)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3">
                            <div class="font-mono text-xs text-slate-500">{{ $point->name }}</div>
                            <div class="font-medium">{{ \Illuminate\Support\Str::limit($point->description ?? '—', 60) }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div>{{ $point->source_filename ?: '—' }}</div>
                            <div class="text-slate-500">{{ $point->folder_path ?: '—' }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">
                            @if ($point->hasCoordinates())
                                {{ number_format($point->latitude, 6, ',', '.') }}, {{ number_format($point->longitude, 6, ',', '.') }}
                            @else
                                <span class="text-amber-700">Sem coordenadas</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($point->customer)
                                <a href="{{ route('customers.show', $point->customer) }}" class="text-blue-700">{{ $point->customer->displayName() }}</a>
                                <div class="text-xs text-emerald-700">Vinculado · {{ $point->match_confidence }}</div>
                            @else
                                <form method="POST" action="{{ route('map-points.update', $point) }}" class="flex flex-wrap gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="customer_id" class="max-w-xs rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        <option value="">Selecionar cliente</option>
                                        @foreach ($customers->where('code', \App\Support\CustomerCode::normalize($point->name)) as $customer)
                                            <option value="{{ $customer->id }}" @selected($point->customer_id === $customer->id)>{{ $customer->displayName() }} (cód. {{ $customer->code }})</option>
                                        @endforeach
                                        @foreach ($customers as $customer)
                                            @continue($customers->where('code', \App\Support\CustomerCode::normalize($point->name))->contains('id', $customer->id))
                                            <option value="{{ $customer->id }}">{{ $customer->displayName() }}</option>
                                        @endforeach
                                    </select>
                                    <button class="rounded-lg bg-slate-900 px-3 py-1 text-xs text-white">Vincular</button>
                                </form>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top">
                            <form method="POST" action="{{ route('map-points.destroy', $point) }}" onsubmit="return confirm('Remover este ponto KML?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-700 hover:underline">Remover</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhum ponto encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $points->links() }}</div>
    </div>
@endsection