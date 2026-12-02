@extends('layouts.app')
@section('title', 'Geocodificar clientes em lote')
@section('subtitle', 'Endereços do cadastro Excel sem coordenadas')

@section('content')
    <p class="mb-4 text-sm text-slate-600">
        <strong>{{ number_format($pending, 0, ',', '.') }}</strong> cliente(s) sem latitude/longitude.
        A geocodificação usa o endereço do cadastro (OpenStreetMap) em lotes de {{ $batchSize }} (~25–40 s por lote).
        Deixe esta aba aberta até concluir.
    </p>

    <div id="geocode-progress" class="mb-4 hidden rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <div id="geocode-progress-text"></div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-blue-100">
            <div id="geocode-progress-bar" class="h-full bg-blue-600 transition-all duration-300" style="width: 0%"></div>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" id="geocode-run" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white disabled:opacity-50" @disabled($pending === 0)>
            Iniciar geocodificação
        </button>
        <a href="{{ route('map.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Ver mapa</a>
        <a href="{{ route('customers.index', ['without_location' => 1]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Listar sem localização</a>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const button = document.getElementById('geocode-run');
            const panel = document.getElementById('geocode-progress');
            const text = document.getElementById('geocode-progress-text');
            const bar = document.getElementById('geocode-progress-bar');
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const batchSize = @json($batchSize);
            let total = @json($pending);
            let processed = 0;

            const renderProgress = (message) => {
                const pct = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 100;
                bar.style.width = pct + '%';
                text.textContent = message;
            };

            async function runGeocode() {
                button.disabled = true;
                panel.classList.remove('hidden');
                let done = false;

                while (!done) {
                    renderProgress(`Geocodificando até ${batchSize} clientes… (${processed} de ${total} concluídos).`);

                    const response = await fetch(@json(route('geocode.batch.run')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ offset: processed }),
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        renderProgress(data.error || 'Falha na geocodificação. Tente novamente.');
                        button.disabled = false;

                        return;
                    }

                    processed = data.processed;
                    total = data.total;
                    const batch = data.batch || {};
                    renderProgress(
                        `Processados ${processed} de ${total} (${Math.round((processed / total) * 100)}%) · lote: ${batch.success ?? 0} ok, ${batch.failed ?? 0} falha, ${batch.skipped ?? 0} sem endereço`,
                    );
                    done = data.done;
                }

                renderProgress('Geocodificação concluída. Redirecionando para o mapa…');
                bar.style.width = '100%';
                window.location.href = @json(route('map.index'));
            }

            button?.addEventListener('click', () => runGeocode().catch(() => {
                renderProgress('Erro inesperado. Tente novamente.');
                button.disabled = false;
            }));
        })();
    </script>
@endpush