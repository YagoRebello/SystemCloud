<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · System Cloud</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen">
    <div class="flex min-h-screen">
        <div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>
        <aside id="app-sidebar" data-sidebar class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-slate-950 text-slate-200 transition duration-200 ease-out lg:static lg:translate-x-0">
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 font-semibold text-white">SC</div>
                <div>
                    <div class="text-sm font-semibold tracking-wide text-white">System Cloud</div>
                    <div class="text-xs text-slate-400">CRM de visitas</div>
                </div>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                @php
                    $user = auth()->user();
                    $items = $user->isAdmin()
                        ? [
                            ['dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
                            ['customers.index', 'Clientes', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75'],
                            ['map.index', 'Mapa de clientes', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z'],
                            ['nearby.index', 'Clientes próximos', 'M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 1118 0z'],
                            ['routes.index', 'Planejar rota', 'M4 6h16M4 12h10M4 18h7'],
                            ['visits.index', 'Visitas', 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                            ['expenses.index', 'Despesas', 'M9 7h6m0 0v10m0-10l-6 6m6-6l6 6'],
                            ['finance.dashboard', 'Financeiro', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                            ['settings.edit', 'Configurações', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a7.9 7.9 0 00.1-2 7.9 7.9 0 00-.1-2l2.1-1.6-2-3.4-2.5 1a8 8 0 00-1.7-1L15 2h-4l-.3 2.6a8 8 0 00-1.7 1l-2.5-1-2 3.4L6.6 9a7.9 7.9 0 00-.1 2 7.9 7.9 0 00.1 2L4.5 14.6l2 3.4 2.5-1a8 8 0 001.7 1L11 22h4l.3-2.6a8 8 0 001.7-1l2.5 1 2-3.4L19.4 15z'],
                        ]
                        : [
                            ['routes.index', 'Planejar rota', 'M4 6h16M4 12h10M4 18h7'],
                            ['expenses.index', 'Despesas', 'M9 7h6m0 0v10m0-10l-6 6m6-6l6 6'],
                            ['visits.index', 'Visitas', 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                            ['settings.edit', 'Configurações', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a7.9 7.9 0 00.1-2 7.9 7.9 0 00-.1-2l2.1-1.6-2-3.4-2.5 1a8 8 0 00-1.7-1L15 2h-4l-.3 2.6a8 8 0 00-1.7 1l-2.5-1-2 3.4L6.6 9a7.9 7.9 0 00-.1 2 7.9 7.9 0 00.1 2L4.5 14.6l2 3.4 2.5-1a8 8 0 001.7 1L11 22h4l.3-2.6a8 8 0 001.7-1l2.5 1 2-3.4L19.4 15z'],
                        ];
                @endphp
                @foreach ($items as [$route, $label, $icon])
                    <a href="{{ route($route) }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ request()->routeIs(explode('.', $route)[0].'*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5' }}">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur-sm">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        data-sidebar-toggle
                        aria-controls="app-sidebar"
                        aria-expanded="false"
                        aria-label="Abrir menu"
                        class="relative z-50 flex min-h-11 min-w-11 touch-manipulation cursor-pointer items-center justify-center rounded-lg border border-slate-200 p-2 lg:hidden"
                    >
                        <span class="sr-only">Menu</span>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h1 class="text-base font-semibold text-slate-900">@yield('title', 'Dashboard')</h1>
                        <p class="text-xs text-slate-500">@yield('subtitle', 'Gestão de clientes e visitas')</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-medium text-slate-900">{{ auth()->user()->name }}</div>
                        <div class="text-xs text-slate-500">{{ auth()->user()->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50">Sair</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                @if (session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
                @endif
                @if (session('import_stats'))
                    @php
                        $importLabels = [
                            'created' => 'Pontos criados',
                            'linked' => 'Vinculados',
                            'skipped' => 'Ignorados',
                            'updated' => 'Atualizados',
                            'geocode_failed' => 'Sem geocodificação',
                        ];
                    @endphp
                    <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        @foreach (session('import_stats') as $key => $value)
                            @if (! is_array($value))
                                <span class="mr-4"><strong>{{ $importLabels[$key] ?? $key }}:</strong> {{ $value }}</span>
                            @endif
                        @endforeach
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        @if ($errors->count() === 1)
                            {{ $errors->first() }}
                        @else
                            <ul class="list-disc space-y-1 pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @include('layouts.partials.mobile-sidebar-script')
    @stack('scripts')
</body>
</html>
