@extends('layouts.app')
@php
    $isAdmin = auth()->user()->isAdmin();
@endphp
@section('title', 'Planejar rota')
@section('subtitle', 'Monte a ordem de visitas e calcule o trajeto')

@section('content')
    @if ($routeError)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $routeError }}</div>
    @endif

    <div class="mx-auto max-w-4xl space-y-4">
        @if ($plan)
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="font-medium text-slate-900">{{ $plan->name }}</div>
                        @if ($plan->estimated_distance_meters)
                            <div class="text-xs text-slate-500">
                                {{ number_format($plan->estimated_distance_meters / 1000, 1, ',', '.') }} km ·
                                {{ gmdate('H:i', $plan->estimated_duration_seconds) }} estimados
                                @if (($stopsWithoutGps ?? 0) > 0)
                                    <span class="text-amber-800">(parcial — {{ $stopsWithoutGps }} sem GPS)</span>
                                @endif
                            </div>
                        @else
                            <div class="text-xs text-slate-500">
                                Distância ainda não calculada ou serviço indisponível.
                                @if (($stopsWithoutGps ?? 0) > 0)
                                    {{ $stopsWithoutGps }} parada(s) sem coordenadas no cadastro.
                                @endif
                            </div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('routes.recalculate', $plan) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Recalcular rota</button>
                    </form>
                </div>

                <ol class="mt-4 space-y-2" id="route-stops">
                    @foreach ($plan->stops as $stop)
                        <li class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-100 p-3 text-sm" data-stop-id="{{ $stop->id }}">
                            <span class="font-mono text-xs text-slate-400">{{ $stop->position }}</span>
                            <div class="flex-1">
                                @if ($isAdmin)
                                    <a href="{{ route('customers.show', $stop->customer) }}" class="font-medium text-blue-700">{{ $stop->customer->displayName() }}</a>
                                @else
                                    <span class="font-medium text-slate-900">{{ $stop->customer->displayName() }}</span>
                                @endif
                                <div class="text-xs text-slate-500">{{ $stop->customer->neighborhood ?: '—' }} · {{ $stop->customer->city ?: '—' }}</div>
                                @if (! $stop->customer->hasCoordinates())
                                    <span class="mt-1 inline-block rounded bg-amber-100 px-1.5 py-0.5 text-xs text-amber-900">sem GPS</span>
                                @endif
                                @if ($suspectByPosition[$stop->position] ?? false)
                                    <div class="mt-1 text-xs text-amber-800">Coordenada suspeita (longe do bairro). Corrija no cadastro.</div>
                                @endif
                                <x-status-badge :status="$stop->status" />
                            </div>
                            <x-nav-buttons :customer="$stop->customer" />
                            @if ($stop->status === \App\Enums\VisitStatus::Pending)
                                <form method="POST" action="{{ route('routes.stops.complete', [$plan, $stop]) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1 text-xs text-white">Concluir parada</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('routes.stops.remove', [$plan, $stop->id]) }}" onsubmit="return confirm('Remover este cliente da rota?')">
                                @csrf
                                <button type="submit" class="text-xs text-rose-600">Remover</button>
                            </form>
                        </li>
                    @endforeach
                </ol>

                <form method="POST" action="{{ route('routes.sequence', $plan) }}" class="mt-3 flex gap-2" data-route-sequence-form>
                    @csrf
                    <div data-ordered-id-inputs>
                        @foreach ($plan->stops as $stop)
                            <input type="hidden" name="ordered_ids[]" value="{{ $stop->id }}">
                        @endforeach
                    </div>
                    <button type="button" id="save-order" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white">Salvar ordem atual</button>
                </form>
            </div>
        @endif

        <form method="GET" class="rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="text-sm font-semibold text-slate-900">Filtrar clientes</h2>
            <p class="mt-1 text-xs text-slate-500">Lista clientes com endereço no cadastro (com ou sem GPS). Região usa CEP/endereço quando o campo Região está vazio.</p>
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
                <select name="region" class="rounded-lg border border-slate-200 px-3 py-2 text-sm">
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
            <p class="mt-2 text-xs text-slate-500">Em «Mais próximo» / «Vizinho mais próximo», paradas sem GPS ficam no final, na ordem em que foram marcadas.</p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <x-use-my-location :lat-value="$lat ?? null" :lng-value="$lng ?? null" />
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Aplicar filtros</button>
                <a href="{{ route('routes.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Limpar</a>
                @if ($hasGeo ?? false)
                    <span class="text-xs text-slate-500">Lista ordenada pela sua localização (quem tem GPS)</span>
                @endif
            </div>
        </form>

        <form method="POST" action="{{ route('routes.store') }}" id="route-store-form" data-route-store-form class="rounded-2xl border border-slate-200 bg-white p-4">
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
            @if ($errors->any())
                <div class="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">
                    Verifique os dados abaixo e tente novamente.
                </div>
            @endif
            <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-900">Nova rota</h2>
                <span class="text-xs text-slate-600">{{ $available->count() }} cliente(s) na lista</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Marque clientes para a rota. Distância e tempo estimados consideram só paradas com coordenadas no cadastro.</p>
            <div class="mt-2 flex gap-2 text-xs">
                <button type="button" id="select-all-customers" class="text-blue-700 hover:underline">Marcar todos</button>
                <button type="button" id="clear-all-customers" class="text-slate-600 hover:underline">Desmarcar todos</button>
            </div>

            <select name="order_mode" class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="manual">Ordem manual (como marcado)</option>
                <option value="proximity">Mais próximo primeiro</option>
                <option value="efficient">Vizinho mais próximo (greedy)</option>
            </select>

            <div id="route-customer-list" class="mt-3 max-h-64 space-y-2 overflow-y-auto rounded-lg border border-slate-100 p-2">
                @forelse ($available as $customer)
                    <div class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="customer_ids[]" value="{{ $customer->id }}" id="route-customer-{{ $customer->id }}" class="route-customer-check mt-1">
                        <div class="min-w-0 flex-1">
                            @if ($customer->code)
                                <span class="font-mono text-xs text-slate-500">{{ $customer->code }}</span> ·
                            @endif
                            {{ $customer->displayName() }}
                            @if (! $customer->hasCoordinates())
                                <span class="rounded bg-amber-100 px-1 text-xs text-amber-900">sem GPS</span>
                            @elseif (($hasGeo ?? false) && isset($customer->distance_km))
                                <span class="text-xs font-medium text-sky-800">{{ number_format($customer->distance_km, 1, ',', '.') }} km</span>
                            @endif
                            <span class="block text-xs text-slate-500">{{ $customer->fullAddress() ?: '—' }}</span>
                            <span class="text-xs text-slate-500">
                                @php $zone = $customer->inferredZone(); @endphp
                                ({{ collect([$customer->neighborhood, $zone ?? $customer->region, $customer->city])->filter()->unique()->join(' · ') ?: '—' }})
                            </span>
                            @if (! $customer->hasCoordinates())
                                @if ($isAdmin)
                                    <button type="submit" form="geocode-customer-{{ $customer->id }}" class="mt-1 text-xs text-amber-800 underline">Geocodificar</button>
                                @else
                                    <p class="mt-1 text-xs text-amber-800">Sem GPS — peça ao admin para geocodificar no cadastro.</p>
                                @endif
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Nenhum cliente para os filtros. Ajuste região/CEP ou cadastre endereço.</p>
                @endforelse
            </div>
            <p id="route-customer-selection-error" class="mt-2 hidden text-xs text-rose-600" role="alert" tabindex="-1"></p>
            @error('customer_ids') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Planejar rota</button>
        </form>

        @if ($isAdmin)
            @foreach ($available->filter(fn ($customer) => ! $customer->hasCoordinates()) as $customer)
                <form id="geocode-customer-{{ $customer->id }}" method="POST" action="{{ route('customers.geocode', $customer) }}" class="hidden">
                    @csrf
                </form>
            @endforeach
        @endif
    </div>
@endsection

@push('scripts')
    @vite(['resources/js/route-plan-ui.js'])
    <script>
        (function () {
            function syncRouteSequenceInputs() {
                const form = document.querySelector('[data-route-sequence-form]');
                const container = form?.querySelector('[data-ordered-id-inputs]');
                if (!form || !container) {
                    return;
                }
                container.replaceChildren();
                document.querySelectorAll('#route-stops [data-stop-id]').forEach((li) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ordered_ids[]';
                    input.value = li.dataset.stopId ?? '';
                    container.appendChild(input);
                });
            }

            function bindRoutePlanUiInline() {
                if (window.__routePlanUiBound) {
                    return;
                }
                window.__routePlanUiBound = true;

                document.getElementById('select-all-customers')?.addEventListener('click', () => {
                    document.querySelectorAll('.route-customer-check').forEach((node) => {
                        node.checked = true;
                    });
                });

                document.getElementById('clear-all-customers')?.addEventListener('click', () => {
                    document.querySelectorAll('.route-customer-check').forEach((node) => {
                        node.checked = false;
                    });
                });

                document.getElementById('save-order')?.addEventListener('click', () => {
                    const form = document.querySelector('[data-route-sequence-form]');
                    if (!form) {
                        return;
                    }
                    syncRouteSequenceInputs();
                    if (!form.querySelector('input[name="ordered_ids[]"]')) {
                        alert('Não há paradas na rota para salvar.');
                        return;
                    }
                    form.submit();
                });

                const storeForm = document.querySelector('[data-route-store-form]');
                const selectionError = document.getElementById('route-customer-selection-error');
                storeForm?.addEventListener('submit', (event) => {
                    const anyChecked = storeForm.querySelectorAll('.route-customer-check:checked').length > 0;
                    if (anyChecked) {
                        selectionError?.classList.add('hidden');
                        return;
                    }
                    event.preventDefault();
                    if (selectionError) {
                        selectionError.textContent = 'Marque pelo menos um cliente na lista antes de planejar a rota.';
                        selectionError.classList.remove('hidden');
                        selectionError.focus();
                    } else {
                        alert('Marque pelo menos um cliente na lista antes de planejar a rota.');
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindRoutePlanUiInline);
            } else {
                bindRoutePlanUiInline();
            }
        })();
    </script>
@endpush