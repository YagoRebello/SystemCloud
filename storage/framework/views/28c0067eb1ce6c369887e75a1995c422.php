<?php $__env->startSection('title', 'Registrar visita'); ?>
<?php $__env->startSection('subtitle', 'Associe a visita a um cliente'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('visits.store')); ?>" class="max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        <?php echo csrf_field(); ?>
        <div>
            <label class="mb-1 block text-sm font-medium">Cliente</label>
            <select name="customer_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">Selecione</option>
                <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($customer->id); ?>" <?php if(old('customer_id', $selectedCustomerId) == $customer->id): echo 'selected'; endif; ?>><?php echo e($customer->displayName()); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <?php $__errorArgs = ['customer_id'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium">Data e hora</label>
                <input type="datetime-local" name="visited_at" value="<?php echo e(old('visited_at', now()->format('Y-m-d\TH:i'))); ?>" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <?php $__errorArgs = ['visited_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Situação</label>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <?php $__currentLoopData = $visitStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($status->value); ?>" <?php if(old('status', $selectedStatus) === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Quem atendeu</label>
            <input name="attended_by" value="<?php echo e(old('attended_by')); ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Motivo (se não visitado)</label>
            <input name="skip_reason" value="<?php echo e(old('skip_reason')); ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <?php $__errorArgs = ['skip_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Observações</label>
            <textarea name="notes" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><?php echo e(old('notes')); ?></textarea>
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar visita</button>
    </form>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/visits/create.blade.php ENDPATH**/ ?>