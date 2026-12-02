@props(['customer'])
<div class="flex flex-wrap gap-2">
    @if ($customer->hasCoordinates())
        <a href="{{ $customer->wazeUrl() }}" target="_blank" rel="noopener" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-medium text-white">Navegar com Waze</a>
        <a href="{{ $customer->googleMapsUrl() }}" target="_blank" rel="noopener" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white">Google Maps</a>
    @else
        <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs text-slate-500">Localização pendente — navegação por coordenadas indisponível</span>
        @if ($customer->fullAddress() !== '')
            <a href="{{ $customer->wazeUrl() }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Waze pelo endereço</a>
            <a href="{{ $customer->googleMapsUrl() }}" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Maps pelo endereço</a>
        @endif
    @endif
</div>
