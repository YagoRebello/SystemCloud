<?php $__env->startSection('title', 'Pontos KML importados'); ?>
<?php $__env->startSection('subtitle', 'Visualize e vincule placemarks do mapa'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="<?php echo e(route('imports.kml.create')); ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-2">Importar outro KML</a>
        <a href="<?php echo e(route('map.index')); ?>" class="rounded-lg border border-slate-300 bg-white px-3 py-2">Mapa de clientes</a>
    </div>

    <p class="mb-4 text-sm text-slate-600">
        <strong><?php echo e(number_format($totals['all'], 0, ',', '.')); ?></strong> pontos no total ·
        <strong><?php echo e(number_format($totals['linked'], 0, ',', '.')); ?></strong> vinculados ·
        <strong><?php echo e(number_format($totals['unlinked'], 0, ',', '.')); ?></strong> sem vínculo
    </p>

    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-5">
        <input name="q" value="<?php echo e(request('q')); ?>" placeholder="Buscar nome ou pasta" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select name="source" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Arquivo KML</option>
            <?php $__currentLoopData = $sources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $source): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($source); ?>" <?php if(request('source') === $source): echo 'selected'; endif; ?>><?php echo e($source); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <select name="link_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Vínculo</option>
            <option value="linked" <?php if(request('link_status') === 'linked'): echo 'selected'; endif; ?>>Vinculados</option>
            <option value="unlinked" <?php if(request('link_status') === 'unlinked'): echo 'selected'; endif; ?>>Sem vínculo</option>
        </select>
        <div class="flex gap-2">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
            <a href="<?php echo e(route('map-points.index')); ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Limpar</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Ponto</th>
                    <th class="px-4 py-3">Arquivo / pasta</th>
                    <th class="px-4 py-3">Coordenadas</th>
                    <th class="px-4 py-3">Cliente</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $points; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $point): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3">
                            <div class="font-mono text-xs text-slate-500"><?php echo e($point->name); ?></div>
                            <div class="font-medium"><?php echo e(\Illuminate\Support\Str::limit($point->description ?? '—', 60)); ?></div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div><?php echo e($point->source_filename ?: '—'); ?></div>
                            <div class="text-slate-500"><?php echo e($point->folder_path ?: '—'); ?></div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">
                            <?php if($point->hasCoordinates()): ?>
                                <?php echo e(number_format($point->latitude, 6, ',', '.')); ?>, <?php echo e(number_format($point->longitude, 6, ',', '.')); ?>

                            <?php else: ?>
                                <span class="text-amber-700">Sem coordenadas</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if($point->customer): ?>
                                <a href="<?php echo e(route('customers.show', $point->customer)); ?>" class="text-blue-700"><?php echo e($point->customer->displayName()); ?></a>
                                <div class="text-xs text-emerald-700">Vinculado · <?php echo e($point->match_confidence); ?></div>
                            <?php else: ?>
                                <form method="POST" action="<?php echo e(route('map-points.update', $point)); ?>" class="flex flex-wrap gap-2">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('PATCH'); ?>
                                    <select name="customer_id" class="max-w-xs rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                        <option value="">Selecionar cliente</option>
                                        <?php $__currentLoopData = $customers->where('code', \App\Support\CustomerCode::normalize($point->name)); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($customer->id); ?>" <?php if($point->customer_id === $customer->id): echo 'selected'; endif; ?>><?php echo e($customer->displayName()); ?> (cód. <?php echo e($customer->code); ?>)</option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php if($customers->where('code', \App\Support\CustomerCode::normalize($point->name))->contains('id', $customer->id)) continue; ?>
                                            <option value="<?php echo e($customer->id); ?>"><?php echo e($customer->displayName()); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <button class="rounded-lg bg-slate-900 px-3 py-1 text-xs text-white">Vincular</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Nenhum ponto encontrado.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="px-4 py-3"><?php echo e($points->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/map-points/index.blade.php ENDPATH**/ ?>