@extends('layouts.app')
@section('title', 'Despesas')
@section('subtitle', 'Relatórios de despesas semanais (RDV)')

@section('content')
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('expenses.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Novo relatório</a>
    </div>

  @if (session('status'))
        <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Período</th>
                    <th class="px-4 py-3">Colaborador</th>
                    <th class="px-4 py-3">Criado por</th>
                    <th class="px-4 py-3 text-right">Total geral</th>
                    <th class="px-4 py-3 text-right">Diferença</th>
                    <th class="px-4 py-3 text-right">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reports as $report)
                    @php
                        $computed = $report->computed_totals ?? [];
                    @endphp
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $report->period_from->format('d/m/Y') }} – {{ $report->period_to->format('d/m/Y') }}
                        </td>
                        <td class="px-4 py-3">{{ $report->collaborator }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $report->user?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\ExpenseMoneyFormat::br((float) ($computed['grand_total'] ?? 0)) }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\ExpenseMoneyFormat::br($report->difference_to_receive) }}</td>
                        <td class="px-4 py-3 text-right">
                            @php
                                $canManageExpense = auth()->user()->isAdmin() || $report->user_id === auth()->id();
                            @endphp
                            <div class="inline-flex flex-wrap justify-end gap-2">
                                @if ($canManageExpense)
                                    <a href="{{ route('expenses.edit', $report) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs text-slate-700">Editar</a>
                                @endif
                                <a href="{{ route('expenses.pdf', $report) }}" class="rounded-lg bg-slate-800 px-3 py-1.5 text-xs font-medium text-white">PDF</a>
                                @if ($canManageExpense)
                                    <form method="POST" action="{{ route('expenses.destroy', $report) }}" onsubmit="return confirm('Remover este relatório?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs text-rose-700">Excluir</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">Nenhum relatório salvo ainda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $reports->links() }}</div>
@endsection