@extends('layouts.app')
@section('title', 'Mapa de clientes')
@section('subtitle', 'Clientes com coordenadas')

@section('content')
    @php
        $filtersActive = collect($filters ?? [])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    @endphp

    <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
        <form id="map-filters" class="grid gap-2 md:grid-cols-[1fr_1fr_1fr_1fr_auto_auto]" method="GET">
            <select name="city" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Cidade</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                @endforeach
            </select>
            <select name="neighborhood" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Bairro</option>
                @foreach ($neighborhoods as $neighborhood)
                    <option value="{{ $neighborhood }}" @selected(($filters['neighborhood'] ?? '') === $neighborhood)>{{ $neighborhood }}</option>
                @endforeach
            </select>
            <select name="region" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Região</option>
                @foreach ($regions as $region)
                    <option value="{{ $region }}" @selected(($filters['region'] ?? '') === $region)>{{ $region }}</option>
                @endforeach
            </select>
            <select name="visit_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Status da visita</option>
                @foreach ($visitStatuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['visit_status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Aplicar filtros</button>
            <a href="{{ route('map.index') }}" class="flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-center text-sm text-slate-700 hover:bg-slate-50">Limpar filtros</a>
        </form>
        @if ($filtersActive)
            <p class="mt-2 text-xs text-amber-800">Filtros ativos — o mapa mostra só o subconjunto selecionado. No total existem <strong>{{ $locatedTotal }}</strong> clientes com coordenadas.</p>
        @endif
        <p class="mt-2 text-xs text-slate-500">
            {{ $pendingLocation }} cliente(s) sem coordenadas ·
            <a href="{{ route('geocode.batch') }}" class="text-blue-700">Geocodificar em lote</a> ·
            <a href="{{ route('imports.kml.create') }}" class="text-blue-700">Importar KML</a>
        </p>
        <div class="mt-3 flex flex-wrap gap-3 text-xs text-slate-600">
            <span class="font-medium text-slate-700">Legenda (visita):</span>
            @foreach ($visitStatuses as $status)
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block h-3 w-3 rounded-full border border-slate-700" style="background: {{ $status->markerColor() }}"></span>
                    {{ $status->label() }}
                </span>
            @endforeach
        </div>
    </div>

    @php
        $mapConfig = [
            'endpoint' => route('map.customers'),
            'locatedTotal' => $locatedTotal,
            'filtersActive' => $filtersActive,
        ];
    @endphp
    <div
        id="customer-map"
        class="relative z-0 h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 lg:h-[34rem]"
        data-map-config="{{ e(json_encode($mapConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT)) }}"
    ></div>
    <p id="map-status" class="mt-2 text-sm text-slate-500">Carregando mapa…</p>
@endsection

@push('scripts')
    @vite(['resources/js/customer-map.js'])
@endpush