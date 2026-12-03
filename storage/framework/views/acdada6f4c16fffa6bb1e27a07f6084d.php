<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['customer']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['customer']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div class="flex flex-wrap gap-2">
    <?php if($customer->hasCoordinates()): ?>
        <a href="<?php echo e($customer->wazeUrl()); ?>" target="_blank" rel="noopener" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-medium text-white">Navegar com Waze</a>
        <a href="<?php echo e($customer->googleMapsUrl()); ?>" target="_blank" rel="noopener" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white">Google Maps</a>
    <?php else: ?>
        <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs text-slate-500">Localização pendente — navegação por coordenadas indisponível</span>
        <?php if($customer->fullAddress() !== ''): ?>
            <a href="<?php echo e($customer->wazeUrl()); ?>" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Waze pelo endereço</a>
            <a href="<?php echo e($customer->googleMapsUrl()); ?>" target="_blank" rel="noopener" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Maps pelo endereço</a>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php /**PATH /var/www/html/resources/views/components/nav-buttons.blade.php ENDPATH**/ ?>