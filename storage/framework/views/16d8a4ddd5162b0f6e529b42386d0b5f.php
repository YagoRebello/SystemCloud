<?php $__env->startSection('title', 'Confirmar importação'); ?>

<?php $__env->startSection('content'); ?>
    <p class="mb-4 text-sm text-slate-600"><?php echo e(count($records)); ?> registros prontos. <?php echo e($duplicates); ?> já existem no cadastro. Nada será gravado até você confirmar.</p>
    <div class="mb-4 max-h-96 overflow-auto rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-3 py-2">Linha</th>
                    <th class="px-3 py-2">Código</th>
                    <th class="px-3 py-2">Cliente</th>
                    <th class="px-3 py-2">Situação</th>
                </tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $record): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr class="border-t">
                        <td class="px-3 py-2"><?php echo e($record['_row']); ?></td>
                        <td class="px-3 py-2 font-mono text-xs"><?php echo e($record['code'] ?? '—'); ?></td>
                        <td class="px-3 py-2"><?php echo e($record['_display']); ?></td>
                        <td class="px-3 py-2 text-xs"><?php echo e(implode(', ', $record['_flags'] ?: ['Novo'])); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
    <form method="POST" action="<?php echo e(route('imports.excel.confirm')); ?>" class="flex flex-wrap items-center gap-3">
        <?php echo csrf_field(); ?>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="update_existing" value="1">
            Atualizar clientes existentes (não sobrescreve sem esta confirmação)
        </label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Confirmar importação</button>
    </form>
    <form method="POST" action="<?php echo e(route('imports.excel.cancel')); ?>" class="mt-3">
        <?php echo csrf_field(); ?>
        <button class="text-sm text-slate-500">Cancelar operação</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/imports/excel/preview.blade.php ENDPATH**/ ?>