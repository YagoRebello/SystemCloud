<?php $__env->startSection('title', 'Visitas'); ?>
<?php $__env->startSection('subtitle', 'Histórico de visitas registradas'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-4">
        <a href="<?php echo e(route('visits.create')); ?>" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Registrar visita</a>
    </div>

    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-5">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Status</option>
            <?php $__currentLoopData = $visitStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <input type="date" name="from" value="<?php echo e(request('from')); ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="to" value="<?php echo e(request('to')); ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
        <a href="<?php echo e(route('visits.index')); ?>" class="rounded-lg px-4 py-2 text-sm text-slate-600">Limpar</a>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Data</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Observações</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $visits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $visit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-3"><?php echo e($visit->visited_at->format('d/m/Y H:i')); ?></td>
                        <td class="px-4 py-3">
                            <a href="<?php echo e(route('customers.show', $visit->customer)); ?>" class="text-blue-700"><?php echo e($visit->customer->displayName()); ?></a>
                        </td>
                        <td class="px-4 py-3"><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $visit->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($visit->status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?php echo e($visit->notes ?: '—'); ?></td>
                        <td class="px-4 py-3"><a href="<?php echo e(route('visits.edit', $visit)); ?>" class="text-xs text-blue-700">Editar</a></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Nenhuma visita encontrada.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3"><?php echo e($visits->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/visits/index.blade.php ENDPATH**/ ?>