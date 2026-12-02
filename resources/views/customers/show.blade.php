@extends('layouts.app')
@section('title', $customer->displayName())
@section('subtitle', $customer->code ? 'Código '.$customer->code : 'Cliente sem código')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Editar</a>
        <a href="{{ route('visits.create', ['customer_id' => $customer->id]) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Registrar visita</a>
        @if (! $customer->hasCoordinates())
            <form method="POST" action="{{ route('customers.geocode', $customer) }}">
                @csrf
                <button class="rounded-lg border border-amber-400 bg-amber-50 px-4 py-2 text-sm text-amber-900">Geocodificar endereço</button>
            </form>
        @endif
        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Excluir este cliente e o histórico vinculado?')">
            @csrf
            @method('DELETE')
            <button class="rounded-lg border border-rose-300 px-4 py-2 text-sm text-rose-700">Excluir</button>
        </form>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                @foreach ([
                    'Código' => $customer->code,
                    'Razão social' => $customer->legal_name,
                    'Nome fantasia' => $customer->trade_name,
                    'CNPJ' => $customer->cnpj,
                    'Contato' => $customer->contact_name,
                    'Telefone' => $customer->phone,
                    'WhatsApp' => $customer->whatsapp,
                    'E-mail' => $customer->email,
                    'CEP' => $customer->zip_code,
                    'Endereço' => $customer->fullAddress(),
                    'Região' => $customer->region,
                    'Vendedor' => $customer->seller_name,
                    'Cód. vendedor' => $customer->seller_code,
                    'Coordenadas' => $customer->hasCoordinates() ? $customer->latitude.', '.$customer->longitude : 'Pendente de localização',
                ] as $label => $value)
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</dt>
                        <dd class="mt-1 text-slate-900">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-4"><x-nav-buttons :customer="$customer" /></div>
        </div>
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-sm font-medium">Status</div>
                <div class="mt-2 flex flex-wrap gap-2">
                    <x-status-badge :status="$customer->status" />
                    <x-status-badge :status="$customer->visit_status" />
                </div>
                @if ($customer->notes)
                    <p class="mt-3 text-sm text-slate-600">{{ $customer->notes }}</p>
                @endif
            </div>
            @if (config('systemcloud.kml_enabled'))
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-sm font-medium">Pontos de mapa</div>
                    @forelse ($customer->mapPoints as $point)
                        <p class="mt-2 text-sm text-slate-600">{{ $point->name }} @if($point->folder_path)<span class="text-xs text-slate-400">({{ $point->folder_path }})</span>@endif</p>
                    @empty
                        <p class="mt-2 text-sm text-slate-500">Nenhum ponto KML vinculado.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-semibold">Histórico de visitas</h2>
        <div class="mt-3 space-y-3">
            @forelse ($customer->visits as $visit)
                <div class="rounded-xl border border-slate-100 p-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <strong>{{ $visit->visited_at->format('d/m/Y H:i') }}</strong>
                        <x-status-badge :status="$visit->status" />
                    </div>
                    <p class="mt-1 text-slate-600">{{ $visit->attended_by ? 'Atendeu: '.$visit->attended_by : '' }} {{ $visit->notes }}</p>
                    <a href="{{ route('visits.edit', $visit) }}" class="text-xs text-blue-700">Editar observações</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">Nenhuma visita registrada.</p>
            @endforelse
        </div>
    </div>
@endsection
