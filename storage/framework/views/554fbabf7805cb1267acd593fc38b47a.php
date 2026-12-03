<?php $__env->startSection('title', $customer->displayName()); ?>
<?php $__env->startSection('subtitle', $customer->code ? 'Código '.$customer->code : 'Cliente sem código'); ?>

<?php $__env->startSection('content'); ?>
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="<?php echo e(route('customers.edit', $customer)); ?>" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Editar</a>
        <a href="<?php echo e(route('visits.create', ['customer_id' => $customer->id])); ?>" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Registrar visita</a>
        <form method="POST" action="<?php echo e(route('customers.destroy', $customer)); ?>" onsubmit="return confirm('Excluir este cliente e o histórico vinculado?')">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <button class="rounded-lg border border-rose-300 px-4 py-2 text-sm text-rose-700">Excluir</button>
        </form>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                <?php $__currentLoopData = [
                    'Código' => $customer->code,
                    'Razão social' => $customer->legal_name,
                    'Nome fantasia' => $customer->trade_name,
                    'CNPJ' => $customer->cnpj,
                    'Contato' => $customer->contact_name,
                    'Telefone' => $customer->phone,
                    'WhatsApp' => $customer->whatsapp,
                    'E-mail' => $customer->email,
                    'CEP' => $customer->zip_code,
                    'Endereço' => $customer->fullAddress(),
                    'Região' => $customer->region,
                    'Vendedor' => $customer->seller_name,
                    'Cód. vendedor' => $customer->seller_code,
                    'Coordenadas' => $customer->hasCoordinates() ? $customer->latitude.', '.$customer->longitude : 'Pendente de localização',
                ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-500"><?php echo e($label); ?></dt>
                        <dd class="mt-1 text-slate-900"><?php echo e($value ?: '—'); ?></dd>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </dl>
            <div class="mt-4"><?php if (isset($component)) { $__componentOriginal232d4a1d025439722cc2a6d3c15027a1 = $component; } ?>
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
<?php endif; ?></div>
        </div>
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-sm font-medium">Status</div>
                <div class="mt-2 flex flex-wrap gap-2">
                    <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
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
<?php endif; ?>
                    <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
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
<?php endif; ?>
                </div>
                <?php if($customer->notes): ?>
                    <p class="mt-3 text-sm text-slate-600"><?php echo e($customer->notes); ?></p>
                <?php endif; ?>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-sm font-medium">Pontos de mapa</div>
                <?php $__empty_1 = true; $__currentLoopData = $customer->mapPoints; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $point): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <p class="mt-2 text-sm text-slate-600"><?php echo e($point->name); ?> <?php if($point->folder_path): ?><span class="text-xs text-slate-400">(<?php echo e($point->folder_path); ?>)</span><?php endif; ?></p>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <p class="mt-2 text-sm text-slate-500">Nenhum ponto KML vinculado.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="text-sm font-semibold">Histórico de visitas</h2>
        <div class="mt-3 space-y-3">
            <?php $__empty_1 = true; $__currentLoopData = $customer->visits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $visit): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="rounded-xl border border-slate-100 p-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <strong><?php echo e($visit->visited_at->format('d/m/Y H:i')); ?></strong>
                        <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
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
<?php endif; ?>
                    </div>
                    <p class="mt-1 text-slate-600"><?php echo e($visit->attended_by ? 'Atendeu: '.$visit->attended_by : ''); ?> <?php echo e($visit->notes); ?></p>
                    <a href="<?php echo e(route('visits.edit', $visit)); ?>" class="text-xs text-blue-700">Editar observações</a>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <p class="text-sm text-slate-500">Nenhuma visita registrada.</p>
            <?php endif; ?>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/customers/show.blade.php ENDPATH**/ ?>