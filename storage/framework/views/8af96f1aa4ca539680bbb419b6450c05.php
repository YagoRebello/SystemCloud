<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> · System Cloud</title>
    <?php echo app('Illuminate\Foundation\Vite')->fonts(); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php echo $__env->yieldPushContent('styles'); ?>
</head>
<body class="min-h-screen">
    <div class="flex min-h-screen">
        <div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>
        <aside data-sidebar class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-slate-950 text-slate-200 transition lg:static lg:translate-x-0">
            <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 font-semibold text-white">SC</div>
                <div>
                    <div class="text-sm font-semibold tracking-wide text-white">System Cloud</div>
                    <div class="text-xs text-slate-400">CRM de visitas</div>
                </div>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <?php
                    $items = [
                        ['dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
                        ['customers.index', 'Clientes', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75'],
                        ['map.index', 'Mapa de clientes', 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z'],
                        ['map-points.index', 'Pontos KML', 'M9 20l-5.4-3.7M3 10.5l6-3.5 6 3.5 6-3.5M21 10.5V20l-6 4M3 10.5V20l6 4'],
                        ['nearby.index', 'Clientes próximos', 'M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 1118 0z'],
                        ['routes.index', 'Planejar rota', 'M4 6h16M4 12h10M4 18h7'],
                        ['visits.index', 'Visitas', 'M8 7V3m8 4V3M3 11h18M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                        ['settings.edit', 'Configurações', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a7.9 7.9 0 00.1-2 7.9 7.9 0 00-.1-2l2.1-1.6-2-3.4-2.5 1a8 8 0 00-1.7-1L15 2h-4l-.3 2.6a8 8 0 00-1.7 1l-2.5-1-2 3.4L6.6 9a7.9 7.9 0 00-.1 2 7.9 7.9 0 00.1 2L4.5 14.6l2 3.4 2.5-1a8 8 0 001.7 1L11 22h4l.3-2.6a8 8 0 001.7-1l2.5 1 2-3.4L19.4 15z'],
                    ];
                ?>
                <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $label, $icon]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route($route)); ?>" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm <?php echo e(request()->routeIs(explode('.', $route)[0].'*') ? 'bg-white/10 text-white' : 'text-slate-300 hover:bg-white/5'); ?>">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="<?php echo e($icon); ?>"/></svg>
                        <?php echo e($label); ?>

                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white/90 px-4 py-3 backdrop-blur">
                <div class="flex items-center gap-3">
                    <button type="button" data-sidebar-toggle class="rounded-lg border border-slate-200 p-2 lg:hidden">
                        <span class="sr-only">Menu</span>
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <h1 class="text-base font-semibold text-slate-900"><?php echo $__env->yieldContent('title', 'Dashboard'); ?></h1>
                        <p class="text-xs text-slate-500"><?php echo $__env->yieldContent('subtitle', 'Gestão de clientes e visitas'); ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <div class="text-sm font-medium text-slate-900"><?php echo e(auth()->user()->name); ?></div>
                        <div class="text-xs text-slate-500"><?php echo e(auth()->user()->email); ?></div>
                    </div>
                    <form method="POST" action="<?php echo e(route('logout')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50">Sair</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                <?php if(session('status')): ?>
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><?php echo e(session('status')); ?></div>
                <?php endif; ?>
                <?php if(session('import_stats')): ?>
                    <?php
                        $importLabels = [
                            'created' => 'Pontos criados',
                            'linked' => 'Vinculados',
                            'skipped' => 'Ignorados',
                            'updated' => 'Atualizados',
                            'geocode_failed' => 'Sem geocodificação',
                        ];
                    ?>
                    <div class="mb-4 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                        <?php $__currentLoopData = session('import_stats'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(! is_array($value)): ?>
                                <span class="mr-4"><strong><?php echo e($importLabels[$key] ?? $key); ?>:</strong> <?php echo e($value); ?></span>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
                <?php if($errors->any()): ?>
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <?php echo e($errors->first()); ?>

                    </div>
                <?php endif; ?>
                <?php echo $__env->yieldContent('content'); ?>
            </main>
        </div>
    </div>
    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/layouts/app.blade.php ENDPATH**/ ?>