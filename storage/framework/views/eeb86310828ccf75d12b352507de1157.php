<?php $__env->startSection('title', 'Novo cliente'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('customers.store')); ?>" class="max-w-5xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        <?php echo csrf_field(); ?>
        <?php echo $__env->make('customers._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Salvar</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/customers/create.blade.php ENDPATH**/ ?>