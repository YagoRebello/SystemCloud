<?php $__env->startSection('title', 'Importar KML'); ?>
<?php $__env->startSection('subtitle', 'Pontos do Google Maps — suporte a KMZ será adicionado depois'); ?>

<?php $__env->startSection('content'); ?>
    <form method="POST" action="<?php echo e(route('imports.kml.store')); ?>" enctype="multipart/form-data" class="max-w-xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
        <?php echo csrf_field(); ?>
        <p class="text-sm text-slate-600">Envie o arquivo .kml do Google My Maps. Pontos com coordenadas ou apenas endereço são aceitos. Vínculo automático usa o código do ponto (ex.: 000780) comparado ao cadastro (780).</p>
        <input type="file" name="file" accept=".kml,.xml" required class="block w-full text-sm">
        <?php $__errorArgs = ['file'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="text-sm text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">Ler pontos</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/imports/kml/create.blade.php ENDPATH**/ ?>