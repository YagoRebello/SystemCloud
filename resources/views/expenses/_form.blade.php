@php
    use App\Support\ExpenseWeeklyReportMath;

    $days = ExpenseWeeklyReportMath::DAYS;
    $dayLabels = ExpenseWeeklyReportMath::DAY_LABELS;
    $grid = old('grid') ? ExpenseWeeklyReportMath::normalizeGrid(old('grid')) : $grid;
    $initialAdvance = old('initial_advance', $report?->initial_advance ?? ($defaults['initial_advance'] ?? 0));
@endphp

@push('scripts')
    @vite(['resources/js/expense-report-form.js'])
@endpush

<form method="POST" action="{{ $action }}" class="space-y-6" data-expense-report-form data-initial-advance="{{ $initialAdvance }}">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4">
        <h1 class="mb-4 text-center text-sm font-bold uppercase tracking-wide text-slate-900">Relatório de despesas - (semanal)</h1>

        <div class="mb-4 grid gap-3 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(1) Colaborador/Prestador</label>
                <input name="collaborator" value="{{ old('collaborator', $report?->collaborator ?? ($defaults['collaborator'] ?? '')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('collaborator') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(A) Adiantamento inicial</label>
                <input type="text" inputmode="decimal" name="initial_advance" data-initial-advance-input data-expense-money value="{{ \App\Support\ExpenseMoneyInput::formatForInput($initialAdvance) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('initial_advance') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(2) Tomador/Empresa contratante</label>
                <input name="company" value="{{ old('company', $report?->company ?? ($defaults['company'] ?? '')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(4) Cargo/Serviço</label>
                <input name="job_title" value="{{ old('job_title', $report?->job_title ?? ($defaults['job_title'] ?? '')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(3) Período — De</label>
                <input type="date" name="period_from" data-period-from value="{{ old('period_from', $report?->period_from?->format('Y-m-d') ?? ($defaults['period_from'] ?? '')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('period_from') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(3) Até</label>
                <input type="date" name="period_to" value="{{ old('period_to', $report?->period_to?->format('Y-m-d') ?? ($defaults['period_to'] ?? '')) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @error('period_to') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        @include('expenses._grid-table', [
            'title' => null,
            'lines' => $grid['main_lines'],
            'linesKey' => 'main_lines',
            'showDateRow' => true,
            'dayDates' => $dayDates,
            'computed' => $computed,
        ])

        <h2 class="mb-2 mt-6 text-sm font-semibold text-slate-800">Despesas com veículo da empresa</h2>
        @include('expenses._grid-table', [
            'title' => null,
            'lines' => $grid['vehicle_lines'],
            'linesKey' => 'vehicle_lines',
            'showDateRow' => false,
            'dayDates' => $dayDates,
            'computed' => $computed,
        ])

        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(6) Carro</label>
                <input name="car" value="{{ old('car', $report?->car ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(7) Placa</label>
                <input name="license_plate" value="{{ old('license_plate', $report?->license_plate ?? '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <table class="mt-4 w-full min-w-[640px] border-collapse text-xs" data-expense-grid>
            <thead>
                <tr class="bg-slate-50">
                    <th class="border border-slate-300 px-2 py-1 text-left font-semibold text-slate-700 w-40"></th>
                    @foreach ($dayLabels as $label)
                        <th class="border border-slate-300 px-1 py-1 text-center font-medium text-slate-600">{{ $label }}</th>
                    @endforeach
                    <th class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-700">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="border border-slate-300 px-2 py-1 font-medium text-slate-800">KMs rodados</td>
                    @foreach ($days as $day)
                        <td class="border border-slate-300 p-0">
                            <input type="number" step="0.01" min="0" name="grid[km_by_day][{{ $day }}]" value="{{ old("grid.km_by_day.$day", $grid['km_by_day'][$day] ?? '') }}" data-km-day="{{ $day }}" class="w-full border-0 px-1 py-1.5 text-center text-xs focus:ring-1 focus:ring-blue-400">
                        </td>
                    @endforeach
                    <td class="border border-slate-300 px-2 py-1 text-center text-slate-400">—</td>
                </tr>
                <tr>
                    <td class="border border-slate-300 px-2 py-1 font-medium text-slate-800">(8) R$ por KMs</td>
                    @foreach ($days as $day)
                        <td class="border border-slate-300 p-0">
                            <input type="text" inputmode="decimal" name="grid[rate_by_day][{{ $day }}]" value="{{ \App\Support\ExpenseMoneyInput::formatForInput(old("grid.rate_by_day.$day", $grid['rate_by_day'][$day] ?? null)) }}" data-rate-day data-expense-money data-day="{{ $day }}" class="w-full border-0 px-1 py-1.5 text-center text-xs focus:ring-1 focus:ring-blue-400">
                        </td>
                    @endforeach
                    <td class="border border-slate-300 px-2 py-1 text-center font-medium" data-rate-line-total>{{ \App\Support\ExpenseMoneyFormat::br((float) ($computed['rate_line_total'] ?? 0)) }}</td>
                </tr>
                <tr class="bg-slate-100 font-semibold">
                    <td class="border border-slate-300 px-2 py-1">Total geral</td>
                    @foreach ($days as $day)
                        <td class="border border-slate-300 px-2 py-1 text-center" data-daily-total="{{ $day }}">{{ \App\Support\ExpenseMoneyFormat::br((float) (($computed['daily_totals'] ?? [])[$day] ?? 0)) }}</td>
                    @endforeach
                    <td class="border border-slate-300 px-2 py-1 text-center" data-grand-total>{{ \App\Support\ExpenseMoneyFormat::br((float) ($computed['grand_total'] ?? 0)) }}</td>
                </tr>
            </tbody>
        </table>

        <p class="mt-4 rounded border border-slate-300 bg-slate-200 px-2 py-1 text-[11px] text-slate-700">
            *Preencher a linha Adiantamento (B) com o valor (A) Adiantamento inicial, apenas no caso de desligamento.
        </p>
        <div class="mt-2 grid gap-3 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">(B) Adiantamento</label>
                <input type="text" inputmode="decimal" name="advance_b" data-advance-b data-expense-money value="{{ \App\Support\ExpenseMoneyInput::formatForInput(old('advance_b', $report?->advance_b)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600">Diferença a receber/devolver</label>
                <input type="text" inputmode="decimal" name="difference_to_receive" data-expense-money value="{{ \App\Support\ExpenseMoneyInput::formatForInput(old('difference_to_receive', $report?->difference_to_receive)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Opcional">
            </div>
        </div>

        <div class="mt-4">
            <label class="mb-1 block text-xs font-medium text-slate-600">(9) Motivo da despesa</label>
            <textarea name="expense_reason" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('expense_reason', $report?->expense_reason ?? '') }}</textarea>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar relatório</button>
        @if ($report)
            <a href="{{ route('expenses.pdf', $report) }}" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Gerar PDF</a>
        @endif
    </div>
</form>