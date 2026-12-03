@php
    use App\Support\ExpenseWeeklyReportMath;

    $days = ExpenseWeeklyReportMath::DAYS;
    $dayLabels = ExpenseWeeklyReportMath::DAY_LABELS;
    $computedKey = $linesKey === 'main_lines' ? 'main_line_totals' : 'vehicle_line_totals';
    $lineTotals = $computed[$computedKey] ?? array_fill(0, count($lines), 0);
@endphp

<table class="w-full min-w-[640px] border-collapse text-xs" data-expense-lines="{{ $linesKey }}">
    <thead>
        <tr class="bg-slate-50">
            <th class="border border-slate-300 px-2 py-1 text-left font-semibold text-slate-700 w-40">
                @if ($showDateRow)
                    (5) Data:
                @endif
            </th>
            @foreach ($dayLabels as $i => $label)
                <th class="border border-slate-300 px-1 py-1 text-center">
                    <div class="font-medium text-slate-600">{{ $label }}</div>
                    @if ($showDateRow && isset($dayDates[$days[$i]]))
                        <div class="text-[10px] font-normal text-slate-500" data-day-date="{{ $days[$i] }}">{{ $dayDates[$days[$i]]->format('d/m/Y') }}</div>
                    @endif
                </th>
            @endforeach
            <th class="border border-slate-300 px-2 py-1 text-center font-semibold text-slate-700">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($lines as $index => $line)
            <tr>
                <td class="border border-slate-300 p-0">
                    @if ($linesKey === 'main_lines' && $index < 2)
                        <span class="block px-2 py-1.5 font-medium text-slate-800">{{ $line['label'] }}</span>
                        <input type="hidden" name="grid[{{ $linesKey }}][{{ $index }}][label]" value="{{ $line['label'] }}">
                    @elseif ($linesKey === 'vehicle_lines' && $index === 0)
                        <span class="block px-2 py-1.5 font-medium text-slate-800">{{ $line['label'] }}</span>
                        <input type="hidden" name="grid[{{ $linesKey }}][{{ $index }}][label]" value="{{ $line['label'] }}">
                    @else
                        <input type="text" name="grid[{{ $linesKey }}][{{ $index }}][label]" value="{{ old("grid.$linesKey.$index.label", $line['label']) }}" placeholder="Descrição" class="w-full border-0 px-2 py-1.5 text-xs focus:ring-1 focus:ring-blue-400">
                    @endif
                </td>
                @foreach ($days as $day)
                    <td class="border border-slate-300 p-0">
                        <input
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            name="grid[{{ $linesKey }}][{{ $index }}][days][{{ $day }}]"
                            value="{{ \App\Support\ExpenseMoneyInput::formatForInput(old("grid.$linesKey.$index.days.$day", $line['days'][$day] ?? null)) }}"
                            data-expense-day
                            data-expense-money
                            data-lines-key="{{ $linesKey }}"
                            data-line-index="{{ $index }}"
                            data-day="{{ $day }}"
                            class="w-full border-0 px-1 py-1.5 text-center text-xs focus:ring-1 focus:ring-blue-400"
                        >
                    </td>
                @endforeach
                <td class="border border-slate-300 px-2 py-1 text-center font-medium" data-line-total="{{ $linesKey }}-{{ $index }}">
                    {{ \App\Support\ExpenseMoneyFormat::br((float) ($lineTotals[$index] ?? 0)) }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>