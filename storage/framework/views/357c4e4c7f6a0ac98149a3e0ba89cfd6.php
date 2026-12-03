<?php $customer = $customer ?? new \App\Models\Customer(); ?>
<div class="grid gap-4 md:grid-cols-2">
    <?php $__currentLoopData = [
        'code' => 'Código do cliente',
        'legal_name' => 'Razão social',
        'trade_name' => 'Nome fantasia',
        'cnpj' => 'CNPJ',
        'contact_name' => 'Nome do contato',
        'phone' => 'Telefone',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'zip_code' => 'CEP',
        'state' => 'Estado (UF)',
        'city' => 'Cidade',
        'neighborhood' => 'Bairro',
        'address' => 'Endereço',
        'number' => 'Número',
        'complement' => 'Complemento',
        'region' => 'Região',
        'seller_code' => 'Código do vendedor',
        'seller_name' => 'Vendedor',
    ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div>
            <label class="mb-1 block text-sm font-medium"><?php echo e($label); ?></label>
            <input name="<?php echo e($name); ?>" value="<?php echo e(old($name, $customer->{$name})); ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <div>
        <label class="mb-1 block text-sm font-medium">Status do cliente</label>
        <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <?php $__currentLoopData = $statuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($status->value); ?>" <?php if(old('status', $customer->status?->value) === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Status da visita</label>
        <select name="visit_status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <?php $__currentLoopData = $visitStatuses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($status->value); ?>" <?php if(old('visit_status', $customer->visit_status?->value) === $status->value): echo 'selected'; endif; ?>><?php echo e($status->label()); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Latitude</label>
        <input name="latitude" value="<?php echo e(old('latitude', $customer->latitude)); ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Somente se conhecida">
    </div>
    <div>
        <label class="mb-1 block text-sm font-medium">Longitude</label>
        <input name="longitude" value="<?php echo e(old('longitude', $customer->longitude)); ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Somente se conhecida">
    </div>
    <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium">Observações</label>
        <textarea name="notes" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><?php echo e(old('notes', $customer->notes)); ?></textarea>
    </div>
</div>
<?php /**PATH /var/www/html/resources/views/customers/_form.blade.php ENDPATH**/ ?>