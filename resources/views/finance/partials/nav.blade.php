@php
    $items = [
        ['finance.dashboard', 'Visão geral'],
        ['finance.transactions.index', 'Movimentações'],
        ['finance.accounts.index', 'Contas'],
        ['finance.cards.index', 'Cartões'],
        ['finance.salary.index', 'Receitas'],
        ['finance.recurrences.index', 'Despesas fixas'],
        ['finance.reimbursements.index', 'Reembolsos'],
        ['finance.reserves.index', 'Reservas'],
        ['finance.reports.index', 'Relatórios'],
    ];
@endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
    <nav class="flex flex-wrap gap-2">
        @foreach ($items as [$route, $label])
            @php
                $active = request()->routeIs($route)
                    || ($route === 'finance.cards.index' && request()->routeIs('finance.cards.*', 'finance.invoices.*'))
                    || ($route === 'finance.salary.index' && request()->routeIs('finance.salary.*'))
                    || ($route === 'finance.recurrences.index' && request()->routeIs('finance.recurrences.*'))
                    || ($route === 'finance.transactions.index' && request()->routeIs('finance.transactions.*'))
                    || ($route === 'finance.accounts.index' && request()->routeIs('finance.accounts.*'))
                    || ($route === 'finance.reports.index' && request()->routeIs('finance.reports.*'));
            @endphp
            <a href="{{ $route === 'finance.recurrences.index' ? route($route, ['kind' => 'expense']) : route($route) }}"
               class="rounded-lg px-3 py-2 text-sm {{ $active ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 ring-1 ring-slate-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>
    <a href="{{ route('finance.transactions.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Novo lançamento</a>
</div>
