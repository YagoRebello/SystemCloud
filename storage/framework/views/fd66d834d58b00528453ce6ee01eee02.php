<?php $__env->startSection('title', 'Mapa de clientes'); ?>
<?php $__env->startSection('subtitle', 'Clientes com coordenadas'); ?>

<?php $__env->startSection('content'); ?>
    <?php
        $filtersActive = collect($filters ?? [])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    ?>

    <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
        <form id="map-filters" class="grid gap-2 md:grid-cols-[1fr_1fr_1fr_1fr_auto_auto]" method="GET">
            <select name="city" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Cidade</option>
                <?php $__currentLoopData = $cities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $city): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($city); ?>" <?php if(($filters['city'] ?? '') === $city): echo 'selected'; endif; ?>><?php echo e($city); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select name="neighborhood" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Bairro</option>
                <?php $__currentLoopData = $neighborhoods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $neighborhood): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($neighborhood); ?>" <?php if(($filters['neighborhood'] ?? '') === $neighborhood): echo 'selected'; endif; ?>><?php echo e($neighborhood); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select name="region" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Região</option>
                <?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($region); ?>" <?php if(($filters['region'] ?? '') === $region): echo 'selected'; endif; ?>><?php echo e($region); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select name="visit_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Status da visita</option>
                <?php $__currentLoopData = $visitStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($status->value); ?>" <?php if(($filters['visit_status'] ?? '') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Aplicar filtros</button>
            <a href="<?php echo e(route('map.index')); ?>" class="flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-center text-sm text-slate-700 hover:bg-slate-50">Limpar filtros</a>
        </form>
        <?php if($filtersActive): ?>
            <p class="mt-2 text-xs text-amber-800">Filtros ativos — o mapa mostra só o subconjunto selecionado. No total existem <strong><?php echo e($locatedTotal); ?></strong> clientes com coordenadas.</p>
        <?php endif; ?>
        <p class="mt-2 text-xs text-slate-500"><?php echo e($pendingLocation); ?> cliente(s) sem coordenadas (cadastro Excel sem ponto no KML ou geocodificação falhou) · <a href="<?php echo e(route('imports.kml.create')); ?>" class="text-blue-700">Importar KML</a></p>
    </div>

    <?php
        $mapConfig = [
            'endpoint' => route('map.customers'),
            'locatedTotal' => $locatedTotal,
            'filtersActive' => $filtersActive,
        ];
    ?>
    <div
        id="customer-map"
        class="relative z-0 h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 lg:h-[34rem]"
        data-map-config="<?php echo e(e(json_encode($mapConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT))); ?>"
    ></div>
    <p id="map-status" class="mt-2 text-sm text-slate-500">Carregando mapa…</p>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/js/customer-map.js']); ?>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/map/index.blade.php ENDPATH**/ ?>