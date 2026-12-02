<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Entrar · System Cloud</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
            <div class="mb-6">
                <div class="mb-3 inline-flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 font-semibold text-white">SC</div>
                <h1 class="text-xl font-semibold text-slate-900">System Cloud</h1>
                <p class="text-sm text-slate-500">Acesse seu CRM de visitas comerciais.</p>
            </div>
            @yield('content')
        </div>
    </div>
</body>
</html>
