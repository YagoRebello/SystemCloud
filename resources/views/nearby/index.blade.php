@extends('layouts.app')
@section('title', 'Clientes próximos')
@section('subtitle', 'Da sua localização ou por filtro de bairro / região')

@section('content')
    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-6">
        <input name="code" value="{{ request('code') }}" placeholder="Código do cliente" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
        <input name="q" value="{{ request('q') }}" placeholder="Endereço ou nome" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <input name="zip_code" value="{{ request('zip_code') }}" placeholder="CEP" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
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
        <input name="radius" value="{{ request('radius', $radius) }}" type="number" min="1" max="80" step="1" title="Raio em km" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Raio (km)">
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="pending_only" value="1" @checked(request()->boolean('pending_only', false))>
            Somente pendentes
        </label>
        <div class="flex flex-wrap items-center gap-2 md:col-span-6">
            <x-use-my-location :lat-value="$lat" :lng-value="$lng" />
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Buscar</button>
            <a href="{{ route('nearby.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Limpar</a>
            @if ($hasGeo)
                <span class="text-xs text-slate-500">Ordenado por distância · raio {{ number_format($radius, 0, ',', '.') }} km</span>
            @endif
        </div>
    </form>

    @if ($unlocated->isNotEmpty())
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            <p class="font-medium">Cliente(s) no cadastro sem coordenadas — aparecem na busca por código/endereço, mas não entram no raio até geocodificar.</p>
            <ul class="mt-2 divide-y divide-amber-200/80">
                @foreach ($unlocated as $customer)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <div>
                            <span class="font-mono text-xs">{{ $customer->code }}</span> ·
                            <a href="{{ route('customers.show', $customer) }}" class="font-medium text-blue-800">{{ $customer->displayName() }}</a>
                            <div class="text-xs">{{ $customer->fullAddress() }}</div>
                        </div>
                        <form method="POST" action="{{ route('customers.geocode', $customer) }}">
                            @csrf
                            <button class="rounded-lg bg-amber-800 px-3 py-1 text-xs text-white">Geocodificar agora</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    @if ($hasGeo)
                        <th class="px-4 py-3">Distância</th>
                    @endif
                    <th class="px-4 py-3">Código</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Bairro</th>
                    <th class="px-4 py-3">Região</th>
                    <th class="px-4 py-3">Endereço</th>
                    <th class="px-4 py-3">Visita</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr class="border-t border-slate-100">
                        @if ($hasGeo)
                            <td class="px-4 py-3 font-medium">{{ number_format($customer->distance_km, 1, ',', '.') }} km</td>
                        @endif
                        <td class="px-4 py-3 font-mono text-xs">{{ $customer->code ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('customers.show', $customer) }}" class="font-medium text-blue-700">{{ $customer->displayName() }}</a>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $customer->neighborhood ?: '—' }}</td>
                        <td class="px-4 py-3 text-xs">{{ $customer->region ?: '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $customer->fullAddress() }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$customer->visit_status" /></td>
                        <td class="px-4 py-3"><x-nav-buttons :customer="$customer" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $hasGeo ? 8 : 7 }}" class="px-4 py-10 text-center text-slate-500">
                            @if (! $hasGeo && ! $hasFieldFilters)
                                Toque em <strong>Usar minha localização</strong> ou preencha um filtro e clique em Buscar.
                            @else
                                Nenhum cliente encontrado com esses critérios.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection