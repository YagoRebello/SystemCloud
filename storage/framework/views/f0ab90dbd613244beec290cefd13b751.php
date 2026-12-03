<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'latName' => 'lat',
    'lngName' => 'lng',
    'latValue' => null,
    'lngValue' => null,
    'autoSubmit' => true,
]));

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

foreach (array_filter(([
    'latName' => 'lat',
    'lngName' => 'lng',
    'latValue' => null,
    'lngValue' => null,
    'autoSubmit' => true,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<input type="hidden" name="<?php echo e($latName); ?>" value="<?php echo e($latValue); ?>" data-geo-lat>
<input type="hidden" name="<?php echo e($lngName); ?>" value="<?php echo e($lngValue); ?>" data-geo-lng>

<button
    type="button"
    data-use-geo
    <?php if($autoSubmit): ?> data-geo-auto-submit <?php endif; ?>
    class="rounded-lg border border-sky-300 bg-sky-50 px-4 py-2 text-sm font-medium text-sky-900 hover:bg-sky-100"
>
    Usar minha localização
</button>

<?php if (! $__env->hasRenderedOnce('97d0a0e3-66b4-4925-a8f7-0607542a851e')): $__env->markAsRenderedOnce('97d0a0e3-66b4-4925-a8f7-0607542a851e'); ?>
    <?php $__env->startPush('scripts'); ?>
        <script>
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-use-geo]');
                if (!button) {
                    return;
                }

                if (!navigator.geolocation) {
                    alert('Geolocalização não disponível neste navegador.');

                    return;
                }

                const form = button.closest('form');
                const latInput = form?.querySelector('[data-geo-lat]');
                const lngInput = form?.querySelector('[data-geo-lng]');
                if (!form || !latInput || !lngInput) {
                    return;
                }

                button.disabled = true;
                const original = button.textContent;
                button.textContent = 'Obtendo localização…';

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        latInput.value = position.coords.latitude.toFixed(7);
                        lngInput.value = position.coords.longitude.toFixed(7);

                        if (button.hasAttribute('data-geo-auto-submit')) {
                            form.submit();
                            return;
                        }

                        button.disabled = false;
                        button.textContent = original;
                    },
                    () => {
                        alert('Não foi possível obter sua localização. Verifique permissão do navegador.');
                        button.disabled = false;
                        button.textContent = original;
                    },
                    { enableHighAccuracy: true, timeout: 15000 },
                );
            });
        </script>
    <?php $__env->stopPush(); ?>
<?php endif; ?><?php /**PATH /var/www/html/resources/views/components/use-my-location.blade.php ENDPATH**/ ?>