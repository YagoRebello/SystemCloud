@extends('layouts.app')
@section('title', 'Planejar rota')
@section('subtitle', 'Monte a ordem de visitas e calcule o trajeto')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')
    @if ($routeError)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $routeError }}</div>
    @endif

    <div class="grid gap-4 xl:grid-cols-2">
        <div class="space-y-4">
            @if ($plan)
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-medium text-slate-900">{{ $plan->name }}</div>
                            @if ($plan->estimated_distance_meters)
                                <div class="text-xs text-slate-500">
                                    {{ number_format($plan->estimated_distance_meters / 1000, 1, ',', '.') }} km ·
                                    {{ gmdate('H:i', $plan->estimated_duration_seconds) }} estimados
                                </div>
                            @else
                                <div class="text-xs text-slate-500">Distância ainda não calculada ou serviço indisponível.</div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('routes.recalculate', $plan) }}">
                            @csrf
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Recalcular rota</button>
                        </form>
                    </div>

                    <ol class="mt-4 space-y-2" id="route-stops">
                        @foreach ($plan->stops as $stop)
                            <li class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-100 p-3 text-sm" data-stop-id="{{ $stop->id }}">
                                <span class="font-mono text-xs text-slate-400">{{ $stop->position }}</span>
                                <div class="flex-1">
                                    <a href="{{ route('customers.show', $stop->customer) }}" class="font-medium text-blue-700">{{ $stop->customer->displayName() }}</a>
                                    <div class="text-xs text-slate-500">{{ $stop->customer->neighborhood ?: '—' }} · {{ $stop->customer->city ?: '—' }}</div>
                                    @php
                                        $routeStopMap = collect($mapStops)->firstWhere('position', $stop->position);
                                    @endphp
                                    @if ($routeStopMap['suspect'] ?? false)
                                        <div class="mt-1 text-xs text-amber-800">Coordenada suspeita (longe do bairro). Veja no mapa ou corrija no cadastro.</div>
                                    @endif
                                    <x-status-badge :status="$stop->status" />
                                </div>
                                <x-nav-buttons :customer="$stop->customer" />
                                @if ($stop->status === \App\Enums\VisitStatus::Pending)
                                    <form method="POST" action="{{ route('routes.stops.complete', [$plan, $stop]) }}">
                                        @csrf
                                        <button class="rounded-lg bg-emerald-600 px-3 py-1 text-xs text-white">Concluir parada</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('routes.stops.remove', [$plan, $stop->id]) }}" onsubmit="return confirm('Remover este cliente da rota?')">
                                    @csrf
                                    <button class="text-xs text-rose-600">Remover</button>
                                </form>
                            </li>
                        @endforeach
                    </ol>

                    <form method="POST" action="{{ route('routes.sequence', $plan) }}" class="mt-3 flex gap-2">
                        @csrf
                        <button type="button" id="save-order" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white">Salvar ordem atual</button>
                    </form>
                </div>
            @endif

            <form method="GET" class="rounded-2xl border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-slate-900">Filtrar clientes</h2>
                <p class="mt-1 text-xs text-slate-500">Inclui clientes com coordenadas no cadastro ou no ponto KML. Região usa CEP/endereço quando o campo Região está vazio.</p>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <input name="q" value="{{ request('q') }}" placeholder="Endereço, rua ou nome" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                    <input name="code" value="{{ request('code') }}" placeholder="Código do cliente" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    <input name="zip_code" value="{{ request('zip_code') }}" placeholder="CEP (ex. 02912)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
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
                </div>
                <label class="mt-2 flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="pending_only" value="1" @checked(request()->boolean('pending_only', false))>
                    Somente visita pendente
                </label>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-use-my-location :lat-value="$lat ?? null" :lng-value="$lng ?? null" />
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Aplicar filtros</button>
                    <a href="{{ route('routes.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Limpar</a>
                    @if ($hasGeo ?? false)
                        <span class="text-xs text-slate-500">Lista ordenada pela sua localização</span>
                    @endif
                </div>
            </form>

            <form method="POST" action="{{ route('routes.store') }}" class="rounded-2xl border border-slate-200 bg-white p-4">
                @csrf
                <input type="hidden" name="filter_code" value="{{ request('code') }}">
                <input type="hidden" name="filter_city" value="{{ request('city') }}">
                <input type="hidden" name="filter_neighborhood" value="{{ request('neighborhood') }}">
                <input type="hidden" name="filter_region" value="{{ request('region') }}">
                <input type="hidden" name="filter_zip_code" value="{{ request('zip_code') }}">
                <input type="hidden" name="filter_q" value="{{ request('q') }}">
                @if (request()->boolean('pending_only', false))
                    <input type="hidden" name="pending_only" value="1">
                @endif
                <input type="hidden" name="origin_latitude" value="{{ $lat }}">
                <input type="hidden" name="origin_longitude" value="{{ $lng }}">
                <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">Nova rota</h2>
                    <span class="text-xs text-slate-600">{{ $available->count() }} cliente(s) na lista</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">Marque os clientes da região/CEP filtrados. Coordenadas vêm do cadastro ou do KML vinculado.</p>
                <div class="mt-2 flex gap-2 text-xs">
                    <button type="button" id="select-all-customers" class="text-blue-700 hover:underline">Marcar todos</button>
                    <button type="button" id="clear-all-customers" class="text-slate-600 hover:underline">Desmarcar todos</button>
                </div>

                <select name="order_mode" class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="manual">Ordem manual (como marcado)</option>
                    <option value="proximity">Mais próximo primeiro</option>
                    <option value="efficient">Vizinho mais próximo (greedy)</option>
                </select>

                @if ($unlocated->isNotEmpty())
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-950">
                        <p class="font-medium">Encontrado no cadastro, mas sem coordenadas no mapa</p>
                        <ul class="mt-2 space-y-2">
                            @foreach ($unlocated as $customer)
                                <li class="flex flex-wrap items-center justify-between gap-2 border-t border-amber-200/80 pt-2 first:border-0 first:pt-0">
                                    <span>
                                        <span class="font-mono text-xs">{{ $customer->code }}</span> · {{ $customer->displayName() }}
                                        <span class="block text-xs text-amber-900">{{ $customer->fullAddress() }}</span>
                                    </span>
                                    <form method="POST" action="{{ route('customers.geocode', $customer) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-amber-800 px-3 py-1 text-xs text-white">Geocodificar</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div id="route-customer-list" class="mt-3 max-h-64 space-y-2 overflow-y-auto rounded-lg border border-slate-100 p-2">
                    @forelse ($available as $customer)
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" class="route-customer-check mt-1">
                            <span>
                                @if ($customer->code)
                                    <span class="font-mono text-xs text-slate-500">{{ $customer->code }}</span> ·
                                @endif
                                {{ $customer->displayName() }}
                                @if (($hasGeo ?? false) && isset($customer->distance_km))
                                    <span class="text-xs font-medium text-sky-800">{{ number_format($customer->distance_km, 1, ',', '.') }} km</span>
                                @endif
                                <span class="block text-xs text-slate-500">{{ $customer->fullAddress() ?: '—' }}</span>
                                <span class="text-xs text-slate-500">
                                    @php $zone = $customer->inferredZone(); @endphp
                                    ({{ collect([$customer->neighborhood, $zone ?? $customer->region, $customer->city])->filter()->unique()->join(' · ') ?: '—' }})
                                </span>
                            </span>
                        </label>
                    @empty
                        <p class="text-sm text-slate-500">Nenhum cliente com coordenadas para os filtros. Tente outra região/CEP ou use geocodificação em lote.</p>
                    @endforelse
                </div>
                @error('customer_ids') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                <button class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Planejar rota</button>
            </form>
        </div>

        <div>
            <div id="route-map" class="h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 xl:h-full min-h-[20rem]"></div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        const map = L.map('route-map').setView([-23.55, -46.63], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);

        const geometry = @json($plan?->geometry);
        const stops = @json($mapStops);

        const bounds = [];

        if (geometry?.coordinates?.length) {
            const latLngs = geometry.coordinates.map(c => [c[1], c[0]]);
            L.polyline(latLngs, { color: '#2563eb', weight: 4 }).addTo(map);
            latLngs.forEach(ll => bounds.push(ll));
        }

        stops.forEach(stop => {
            if (stop.lat == null || stop.lng == null) return;
            L.marker([stop.lat, stop.lng]).addTo(map).bindPopup(`${stop.position}. ${stop.name}`);
            bounds.push([stop.lat, stop.lng]);
        });

        if (bounds.length) map.fitBounds(bounds, { padding: [30, 30] });

        document.getElementById('select-all-customers')?.addEventListener('click', () => {
            document.querySelectorAll('.route-customer-check').forEach(el => { el.checked = true; });
        });
        document.getElementById('clear-all-customers')?.addEventListener('click', () => {
            document.querySelectorAll('.route-customer-check').forEach(el => { el.checked = false; });
        });

        document.getElementById('save-order')?.addEventListener('click', () => {
            const form = document.getElementById('save-order').closest('form');
            [...form.querySelectorAll('input[name="ordered_ids[]"]')].forEach(el => el.remove());
            document.querySelectorAll('#route-stops [data-stop-id]').forEach(li => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ordered_ids[]';
                input.value = li.dataset.stopId;
                form.appendChild(input);
            });
            form.submit();
        });
    </script>
@endpush