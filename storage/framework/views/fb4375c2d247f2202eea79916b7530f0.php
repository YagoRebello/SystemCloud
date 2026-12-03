<?php $__env->startSection('title', 'Configurações'); ?>
<?php $__env->startSection('subtitle', 'Preferências da sua conta'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('settings.update')); ?>" class="max-w-lg space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PATCH'); ?>
        <div>
            <label class="mb-1 block text-sm font-medium">Nome</label>
            <input name="name" value="<?php echo e(old('name', $user->name)); ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Navegador preferido</label>
            <select name="preferred_navigator" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <?php $__currentLoopData = $navigators; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $navigator): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($navigator->value); ?>" <?php if(old('preferred_navigator', $user->preferred_navigator?->value) === $navigator->value): echo 'selected'; endif; ?>><?php echo e($navigator->label()); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Raio padrão para clientes próximos (km)</label>
            <input type="number" name="default_radius_km" min="1" max="50" value="<?php echo e(old('default_radius_km', $user->default_radius_km ?? 5)); ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <?php $__errorArgs = ['default_radius_km'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/settings/edit.blade.php ENDPATH**/ ?>