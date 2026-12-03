<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['status']));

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

foreach (array_filter((['status']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $color = method_exists($status, 'color') ? $status->color() : 'slate';
    $classes = [
        'amber' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'emerald' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
        'slate' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'rose' => 'bg-rose-50 text-rose-800 ring-rose-200',
        'sky' => 'bg-sky-50 text-sky-800 ring-sky-200',
    ][$color] ?? 'bg-slate-100 text-slate-700 ring-slate-200';
?>
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset <?php echo e($classes); ?>">
    <?php echo e($status->label()); ?>

</span>
<?php /**PATH /var/www/html/resources/views/components/status-badge.blade.php ENDPATH**/ ?>