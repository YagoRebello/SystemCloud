@extends('layouts.app')
@section('title', 'Geocodificação')
@section('subtitle', 'Localizar clientes pelo endereço do cadastro (OpenStreetMap)')

@section('content')
    <p class="mb-4 text-sm text-slate-600">
        O processamento roda em <strong>filas no servidor</strong>. Depois de iniciar, você pode sair desta página.
        Um worker de fila precisa estar ativo no Blitz (configurado no deploy).
    </p>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            ['Total cadastrados', $stats['total']],
            ['Localizados', $stats['located']],
            ['Pendentes', $stats['pending']],
            ['Não encontrados', $stats['failed']],
            ['Endereço insuficiente', $stats['insufficient']],
        ] as [$label, $value])
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="text-xs uppercase tracking-wide text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($value, 0, ',', '.') }}</div>
            </div>
        @endforeach
    </div>

    <div id="geocode-progress" class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900 {{ $activeRun ? '' : 'hidden' }}">
        <div id="geocode-progress-text">
            @if ($activeRun)
                Corrida #{{ $activeRun->id }} — {{ $activeRun->processed }} / {{ $activeRun->total }} ({{ $activeRun->progressPercent() }}%)
            @endif
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-blue-100">
            <div id="geocode-progress-bar" class="h-full bg-blue-600 transition-all duration-300" style="width: {{ $activeRun?->progressPercent() ?? 0 }}%"></div>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="button" id="geocode-start" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white disabled:opacity-50" @disabled($activeRun)>
            Iniciar processamento em lote
        </button>
        <button type="button" id="geocode-reprocess" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm disabled:opacity-50" @disabled($activeRun)>
            Reprocessar pendentes e falhas
        </button>
        <a href="{{ route('customers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Ver clientes</a>
        <a href="{{ route('customers.index', ['without_location' => 1]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Sem coordenadas</a>
    </div>

    <details class="mt-6 text-sm text-slate-600">
        <summary class="cursor-pointer font-medium text-slate-800">Modo manual (aba aberta)</summary>
        <p class="mt-2">Se o worker de fila não estiver ativo, use o modo legado abaixo — {{ $pendingLegacy }} pendente(s), lotes de {{ $batchSize }}.</p>
        <button type="button" id="geocode-run-legacy" class="mt-2 rounded-lg border border-amber-400 bg-amber-50 px-4 py-2 text-sm text-amber-950" @disabled($pendingLegacy === 0)>
            Geocodificar via navegador (legado)
        </button>
    </details>
@endsection

@push('scripts')
    <script>
        (() => {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const panel = document.getElementById('geocode-progress');
            const text = document.getElementById('geocode-progress-text');
            const bar = document.getElementById('geocode-progress-bar');
            const startBtn = document.getElementById('geocode-start');
            const reprocessBtn = document.getElementById('geocode-reprocess');
            let pollTimer = null;

            const setButtonsDisabled = (disabled) => {
                startBtn.disabled = disabled;
                reprocessBtn.disabled = disabled;
            };

            const renderRun = (run) => {
                if (! run) {
                    panel.classList.add('hidden');

                    return;
                }
                panel.classList.remove('hidden');
                const pct = run.progress_percent ?? 0;
                bar.style.width = pct + '%';
                text.textContent = `Corrida #${run.id} — ${run.processed} / ${run.total} (${pct}%) · ok ${run.located}, falha ${run.failed}, sem endereço ${run.insufficient}`;
            };

            const poll = async () => {
                const response = await fetch(@json(route('geocode.status')), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await response.json();
                renderRun(data.run);

                if (data.run?.status === 'running') {
                    setButtonsDisabled(true);
                    pollTimer = window.setTimeout(poll, 4000);
                } else {
                    setButtonsDisabled(false);
                    if (pollTimer) {
                        clearTimeout(pollTimer);
                        pollTimer = null;
                    }
                }
            };

            const postStart = async (url) => {
                setButtonsDisabled(true);
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({}),
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    alert(data.error || 'Não foi possível iniciar.');
                    setButtonsDisabled(false);

                    return;
                }
                poll();
            };

            startBtn?.addEventListener('click', () => postStart(@json(route('geocode.start'))));
            reprocessBtn?.addEventListener('click', () => postStart(@json(route('geocode.reprocess'))));

            if (@json((bool) $activeRun)) {
                poll();
            }

            const legacyBtn = document.getElementById('geocode-run-legacy');
            let processed = 0;
            let total = @json($pendingLegacy);
            const batchSize = @json($batchSize);

            legacyBtn?.addEventListener('click', async () => {
                legacyBtn.disabled = true;
                panel.classList.remove('hidden');
                let done = false;
                while (!done) {
                    const response = await fetch(@json(route('geocode.batch.run')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ offset: processed }),
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        text.textContent = data.error || 'Falha';
                        legacyBtn.disabled = false;

                        return;
                    }
                    processed = data.processed;
                    total = data.total;
                    const batch = data.batch || {};
                    const pct = total > 0 ? Math.round((processed / total) * 100) : 100;
                    bar.style.width = pct + '%';
                    text.textContent = `Legado: ${processed}/${total} — lote ok ${batch.success ?? 0}`;
                    done = data.done;
                }
                window.location.reload();
            });
        })();
    </script>
@endpush