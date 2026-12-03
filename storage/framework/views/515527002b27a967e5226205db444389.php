<?php $__env->startSection('title', 'Importar planilha'); ?>
<?php $__env->startSection('subtitle', 'Mapeamento genérico de colunas — os nomes reais serão ajustados quando a planilha da empresa for fornecida'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('imports.excel.store')); ?>" enctype="multipart/form-data" class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        <?php echo csrf_field(); ?>
        <p class="text-sm text-slate-600">Selecione um arquivo .xlsx, .xls ou .csv. Na etapa seguinte você escolhe a aba (por exemplo Clientes) e mapeia as colunas.</p>
        <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="block w-full text-sm">
        <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-sm text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Continuar</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/imports/excel/create.blade.php ENDPATH**/ ?>