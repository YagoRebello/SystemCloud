<?php $__env->startSection('title', 'Clientes'); ?>
<?php $__env->startSection('subtitle', 'Cadastro, pesquisa e filtros'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="<?php echo e(route('customers.create')); ?>" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Novo cliente</a>
        <a href="<?php echo e(route('imports.excel.create')); ?>" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm">Importar Excel</a>
        <a href="<?php echo e(route('imports.kml.create')); ?>" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm">Importar KML</a>
    </div>

    <form class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-6" method="GET">
        <?php if(request()->boolean('without_location')): ?>
            <input type="hidden" name="without_location" value="1">
        <?php endif; ?>
        <input name="q" value="<?php echo e(request('q')); ?>" placeholder="Código, nome, CNPJ ou endereço" class="rounded-lg border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select name="city" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Cidade</option>
            <?php $__currentLoopData = $cities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $city): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($city); ?>" <?php if(request('city') === $city): echo 'selected'; endif; ?>><?php echo e($city); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <select name="neighborhood" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Bairro</option>
            <?php $__currentLoopData = $neighborhoods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $neighborhood): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($neighborhood); ?>" <?php if(request('neighborhood') === $neighborhood): echo 'selected'; endif; ?>><?php echo e($neighborhood); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <select name="region" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Região</option>
            <?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($region); ?>" <?php if(request('region') === $region): echo 'selected'; endif; ?>><?php echo e($region); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Status</option>
            <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <select name="visit_status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Visita</option>
            <?php $__currentLoopData = $visitStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($status->value); ?>" <?php if(request('visit_status') === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <div class="md:col-span-6 flex gap-2">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Filtrar</button>
            <a href="<?php echo e(route('customers.index')); ?>" class="rounded-lg px-4 py-2 text-sm text-slate-600">Limpar</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">Cidade</th>
                        <th class="px-4 py-3">Bairro</th>
                        <th class="px-4 py-3">Vendedor</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Localização</th>
                        <th class="px-4 py-3">Visita</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr class="border-t border-slate-100 hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs"><?php echo e($customer->code ?: '—'); ?></td>
                            <td class="px-4 py-3">
                                <a href="<?php echo e(route('customers.show', $customer)); ?>" class="font-medium text-blue-700"><?php echo e($customer->displayName()); ?></a>
                                <div class="text-xs text-slate-500"><?php echo e($customer->cnpj); ?></div>
                            </td>
                            <td class="px-4 py-3"><?php echo e($customer->city ?: '—'); ?></td>
                            <td class="px-4 py-3"><?php echo e($customer->neighborhood ?: '—'); ?></td>
                            <td class="px-4 py-3 text-xs"><?php echo e($customer->seller_name ?: '—'); ?></td>
                            <td class="px-4 py-3"><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $customer->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customer->status)]); ?>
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
                            <td class="px-4 py-3 text-xs"><?php echo e($customer->hasCoordinates() ? 'No mapa' : 'Pendente'); ?></td>
                            <td class="px-4 py-3"><?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $customer->visit_status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customer->visit_status)]); ?>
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
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">Nenhum cliente cadastrado.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3"><?php echo e($customers->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/customers/index.blade.php ENDPATH**/ ?>