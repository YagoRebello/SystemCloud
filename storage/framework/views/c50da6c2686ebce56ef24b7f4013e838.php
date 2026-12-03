<?php $__env->startSection('title', 'Clientes próximos'); ?>
<?php $__env->startSection('subtitle', 'Da sua localização ou por filtro de bairro / região'); ?>

<?php $__env->startSection('content'); ?>
    <form method="GET" class="mb-4 grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-6">
        <input name="code" value="<?php echo e(request('code')); ?>" placeholder="Código do cliente" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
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
        <input name="radius" value="<?php echo e(request('radius', $radius)); ?>" type="number" min="1" max="80" step="1" title="Raio em km" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Raio (km)">
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="pending_only" value="1" <?php if(request()->boolean('pending_only', true)): echo 'checked'; endif; ?>>
            Somente pendentes
        </label>
        <div class="flex flex-wrap items-center gap-2 md:col-span-6">
            <?php if (isset($component)) { $__componentOriginal3828671100ddd8b95b5b00e5b5797f78 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3828671100ddd8b95b5b00e5b5797f78 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.use-my-location','data' => ['latValue' => $lat,'lngValue' => $lng]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('use-my-location'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['lat-value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lat),'lng-value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lng)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3828671100ddd8b95b5b00e5b5797f78)): ?>
<?php $attributes = $__attributesOriginal3828671100ddd8b95b5b00e5b5797f78; ?>
<?php unset($__attributesOriginal3828671100ddd8b95b5b00e5b5797f78); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3828671100ddd8b95b5b00e5b5797f78)): ?>
<?php $component = $__componentOriginal3828671100ddd8b95b5b00e5b5797f78; ?>
<?php unset($__componentOriginal3828671100ddd8b95b5b00e5b5797f78); ?>
<?php endif; ?>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Buscar</button>
            <a href="<?php echo e(route('nearby.index')); ?>" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Limpar</a>
            <?php if($hasGeo): ?>
                <span class="text-xs text-slate-500">Ordenado por distância · raio <?php echo e(number_format($radius, 0, ',', '.')); ?> km</span>
            <?php endif; ?>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <?php if($hasGeo): ?>
                        <th class="px-4 py-3">Distância</th>
                    <?php endif; ?>
                    <th class="px-4 py-3">Código</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Bairro</th>
                    <th class="px-4 py-3">Região</th>
                    <th class="px-4 py-3">Endereço</th>
                    <th class="px-4 py-3">Visita</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="border-t border-slate-100">
                        <?php if($hasGeo): ?>
                            <td class="px-4 py-3 font-medium"><?php echo e(number_format($customer->distance_km, 1, ',', '.')); ?> km</td>
                        <?php endif; ?>
                        <td class="px-4 py-3 font-mono text-xs"><?php echo e($customer->code ?: '—'); ?></td>
                        <td class="px-4 py-3">
                            <a href="<?php echo e(route('customers.show', $customer)); ?>" class="font-medium text-blue-700"><?php echo e($customer->displayName()); ?></a>
                        </td>
                        <td class="px-4 py-3 text-xs"><?php echo e($customer->neighborhood ?: '—'); ?></td>
                        <td class="px-4 py-3 text-xs"><?php echo e($customer->region ?: '—'); ?></td>
                        <td class="px-4 py-3 text-xs text-slate-600"><?php echo e($customer->fullAddress()); ?></td>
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
                        <td class="px-4 py-3"><?php if (isset($component)) { $__componentOriginal232d4a1d025439722cc2a6d3c15027a1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal232d4a1d025439722cc2a6d3c15027a1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.nav-buttons','data' => ['customer' => $customer]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('nav-buttons'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['customer' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customer)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal232d4a1d025439722cc2a6d3c15027a1)): ?>
<?php $attributes = $__attributesOriginal232d4a1d025439722cc2a6d3c15027a1; ?>
<?php unset($__attributesOriginal232d4a1d025439722cc2a6d3c15027a1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal232d4a1d025439722cc2a6d3c15027a1)): ?>
<?php $component = $__componentOriginal232d4a1d025439722cc2a6d3c15027a1; ?>
<?php unset($__componentOriginal232d4a1d025439722cc2a6d3c15027a1); ?>
<?php endif; ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="<?php echo e($hasGeo ? 8 : 7); ?>" class="px-4 py-10 text-center text-slate-500">
                            <?php if(! $hasGeo && ! $hasFieldFilters): ?>
                                Toque em <strong>Usar minha localização</strong> ou preencha um filtro e clique em Buscar.
                            <?php else: ?>
                                Nenhum cliente encontrado com esses critérios.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/nearby/index.blade.php ENDPATH**/ ?>