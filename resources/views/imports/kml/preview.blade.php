@extends('layouts.app')
@section('title', 'Prévia do KML')

@section('content')
    <p class="mb-4 text-sm text-slate-600">
        Arquivo <strong>{{ $filename }}</strong> · {{ $totalPoints }} pontos · {{ $duplicates }} já importados (serão ignorados).
        @if ($withAutoLink > 0)
            <span class="block text-emerald-800">{{ $withAutoLink }} ponto(s) com vínculo automático por código.</span>
        @endif
        @if ($needsGeocode > 0)
            <span class="block text-amber-800">{{ $needsGeocode }} ponto(s) sem coordenadas no KML — geocodificação em lotes de {{ $batchSize }} (~30–45 s por lote). Na primeira vez, {{ $totalPoints }} pontos podem levar cerca de <strong>40–60 minutos</strong>; deixe esta aba aberta.</span>
        @endif
        @if ($importInProgress ?? false)
            <span class="block text-sky-800">Importação em andamento: {{ $importProcessed }} de {{ $totalPoints }} já processados. Clique em <strong>Salvar pontos</strong> para continuar ou recarregue e clique de novo.</span>
        @endif
        @if ($totalPoints > count($points))
            <span class="block text-slate-500">Exibindo {{ count($points) }} de {{ $totalPoints }} na prévia.</span>
        @endif
    </p>

    <div id="kml-import-progress" class="mb-4 hidden rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <div id="kml-import-progress-text"></div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-blue-100">
            <div id="kml-import-progress-bar" class="h-full bg-blue-600 transition-all duration-300" style="width: 0%"></div>
        </div>
    </div>

    <div class="mb-4 max-h-[32rem] overflow-auto rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Ponto</th>
                    <th class="px-3 py-2">Pasta</th>
                    <th class="px-3 py-2">Coordenadas</th>
                    <th class="px-3 py-2">Correspondência</th>
                    <th class="px-3 py-2">Vincular a</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($points as $point)
                    <tr class="border-t align-top">
                        <td class="px-3 py-2">
                            <div class="font-medium">{{ $point['name'] }}</div>
                            <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($point['description'] ?? '', 80) }}</div>
                            @if ($point['already_imported'])
                                <div class="text-xs text-amber-700">Já importado</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $point['folder_path'] ?: '—' }}</td>
                        <td class="px-3 py-2 text-xs">
                            @if ($point['latitude'] !== null && $point['longitude'] !== null)
                                <span class="font-mono">{{ $point['latitude'] }}, {{ $point['longitude'] }}</span>
                            @else
                                <span class="text-amber-700">Endereço</span>
                                <div class="max-w-xs text-slate-600">{{ $point['address'] ?? '—' }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-xs">{{ $point['match_reason'] }}</td>
                        <td class="px-3 py-2 text-xs">
                            @if (!empty($point['auto_link']))
                                <span class="text-emerald-700">Vincular pelo código {{ $point['name'] }}</span>
                            @elseif (!empty($point['suggested_customer_id']))
                                <span class="text-sky-700">Sugerido: {{ $point['suggested_customer_name'] }}</span>
                            @else
                                <span class="text-slate-500">Sem vínculo automático</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <button type="button" id="kml-import-run" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white disabled:opacity-50">Salvar pontos</button>
    <form method="POST" action="{{ route('imports.kml.cancel') }}" class="mt-3 inline">@csrf<button type="submit" class="ml-3 text-sm text-slate-500">Cancelar</button></form>
@endsection

@push('scripts')
    <script>
        (() => {
            const button = document.getElementById('kml-import-run');
            const panel = document.getElementById('kml-import-progress');
            const text = document.getElementById('kml-import-progress-text');
            const bar = document.getElementById('kml-import-progress-bar');
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const total = @json($totalPoints);
            const batchSize = @json($batchSize);
            let processed = @json($importProcessed ?? 0);

            const fmtEta = (remainingPoints) => {
                const batches = Math.ceil(remainingPoints / batchSize);
                const minutes = Math.ceil((batches * 35) / 60);
                if (minutes < 2) {
                    return 'menos de 2 minutos';
                }
                return `cerca de ${minutes} minutos`;
            };

            const renderProgress = (message) => {
                const pct = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 0;
                bar.style.width = pct + '%';
                text.textContent = message;
            };

            async function runImport() {
                button.disabled = true;
                panel.classList.remove('hidden');
                let done = false;

                while (!done) {
                    const remaining = Math.max(0, total - processed);
                    renderProgress(
                        `Geocodificando lote de até ${batchSize} endereços… (${fmtEta(remaining)} restantes). Já concluídos: ${processed} de ${total}.`,
                    );

                    const response = await fetch(@json(route('imports.kml.confirm-batch')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        renderProgress(data.error || ('Falha na importação (HTTP ' + response.status + '). Você pode tentar de novo — o progresso salvo foi preservado.'));
                        button.disabled = false;
                        return;
                    }

                    processed = data.processed;
                    const failed = data.totals?.geocode_failed ?? 0;
                    renderProgress(
                        `Processados ${processed} de ${total} (${Math.round((processed / total) * 100)}%) · lote: +${data.batch.created} pontos · vinculados: ${data.batch.linked}${failed > 0 ? ' · falhas de geocode: ' + failed : ''}`,
                    );
                    done = data.done;
                }

                renderProgress('Importação concluída. Redirecionando…');
                bar.style.width = '100%';
                window.location.href = @json(route('map.index'));
            }

            button?.addEventListener('click', () => runImport().catch(() => {
                renderProgress('Erro inesperado ao importar. Tente novamente.');
                button.disabled = false;
            }));
        })();
    </script>
@endpush