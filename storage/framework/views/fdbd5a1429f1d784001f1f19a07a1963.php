<?php $__env->startSection('title', 'Mapear colunas'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('imports.excel.mapping.store')); ?>" class="space-y-4">
        <?php echo csrf_field(); ?>
        <p class="text-sm text-slate-600">Aba <strong><?php echo e($sheet); ?></strong> · <?php echo e($total); ?> linhas de dados. Ajuste o mapeamento se o palpite automático estiver incorreto.</p>
        <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-5 md:grid-cols-2">
            <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div>
                    <label class="mb-1 block text-sm font-medium"><?php echo e($label); ?></label>
                    <select name="mapping[<?php echo e($field); ?>]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Não importar</option>
                        <?php $__currentLoopData = $headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($index); ?>" <?php if(($mapping[$field] ?? null) === $index): echo 'selected'; endif; ?>><?php echo e($header); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
            <table class="min-w-full text-left text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <?php $__currentLoopData = $headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <th class="px-3 py-2"><?php echo e($header); ?></th>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr class="border-t">
                            <?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <td class="px-3 py-2 whitespace-nowrap"><?php echo e($cell); ?></td>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        </div>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Gerar prévia</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/imports/excel/mapping.blade.php ENDPATH**/ ?>