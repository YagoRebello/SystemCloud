@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Visão geral da operação')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ([
            ['Total de clientes', $totalCustomers, 'customers.index', []],
            ['Com localização', $withLocation, 'map.index', []],
            ['Sem localização', $withoutLocation, 'customers.index', ['without_location' => 1]],
            ['Pendentes de visita', $pendingVisits, 'nearby.index', []],
            ['Clientes visitados', $visitedCustomers, 'visits.index', []],
            ['Visitas hoje', $visitsToday, 'visits.index', []],
        ] as [$label, $value, $route, $params])
            <a href="{{ route($route, $params) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-blue-200">
                <div class="text-sm text-slate-500">{{ $label }}</div>
                <div class="mt-2 text-3xl font-semibold text-slate-900">{{ $value }}</div>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('imports.excel.create') }}" class="rounded-xl bg-slate-900 px-4 py-3 text-sm font-medium text-white">Importar planilha</a>
        <a href="{{ route('imports.kml.create') }}" class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-medium text-white">Importar KML</a>
        <a href="{{ route('nearby.index') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Clientes próximos</a>
        <a href="{{ route('routes.index') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Planejar rota</a>
        <a href="{{ route('customers.create') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Novo cliente</a>
        <a href="{{ route('map.index') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Abrir mapa</a>
        <a href="{{ route('visits.create') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Registrar visita</a>
        <a href="{{ route('map-points.index') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Pontos KML importados</a>
        <a href="{{ route('geocode.batch') }}" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Geocodificar em lote</a>
    </div>
@endsection
