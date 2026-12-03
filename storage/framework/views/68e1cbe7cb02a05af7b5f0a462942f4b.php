<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('subtitle', 'Visão geral da operação'); ?>

<?php $__env->startSection('content'); ?>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php $__currentLoopData = [
            ['Total de clientes', $totalCustomers, 'customers.index', []],
            ['Com localização', $withLocation, 'map.index', []],
            ['Sem localização', $withoutLocation, 'customers.index', ['without_location' => 1]],
            ['Pendentes de visita', $pendingVisits, 'nearby.index', []],
            ['Clientes visitados', $visitedCustomers, 'visits.index', []],
            ['Visitas hoje', $visitsToday, 'visits.index', []],
        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $value, $route, $params]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route($route, $params)); ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-blue-200">
                <div class="text-sm text-slate-500"><?php echo e($label); ?></div>
                <div class="mt-2 text-3xl font-semibold text-slate-900"><?php echo e($value); ?></div>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <a href="<?php echo e(route('imports.excel.create')); ?>" class="rounded-xl bg-slate-900 px-4 py-3 text-sm font-medium text-white">Importar planilha</a>
        <a href="<?php echo e(route('imports.kml.create')); ?>" class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-medium text-white">Importar KML</a>
        <a href="<?php echo e(route('nearby.index')); ?>" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Clientes próximos</a>
        <a href="<?php echo e(route('routes.index')); ?>" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Planejar rota</a>
        <a href="<?php echo e(route('customers.create')); ?>" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Novo cliente</a>
        <a href="<?php echo e(route('map.index')); ?>" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Abrir mapa</a>
        <a href="<?php echo e(route('visits.create')); ?>" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Registrar visita</a>
        <a href="<?php echo e(route('map-points.index')); ?>" class="rounded-xl bg-white px-4 py-3 text-sm font-medium ring-1 ring-slate-200">Pontos KML importados</a>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/dashboard.blade.php ENDPATH**/ ?>