@props([
    'latName' => 'lat',
    'lngName' => 'lng',
    'latValue' => null,
    'lngValue' => null,
    'autoSubmit' => true,
])

<input type="hidden" name="{{ $latName }}" value="{{ $latValue }}" data-geo-lat>
<input type="hidden" name="{{ $lngName }}" value="{{ $lngValue }}" data-geo-lng>

<button
    type="button"
    data-use-geo
    @if ($autoSubmit) data-geo-auto-submit @endif
    class="rounded-lg border border-sky-300 bg-sky-50 px-4 py-2 text-sm font-medium text-sky-900 hover:bg-sky-100"
>
    Usar minha localização
</button>

@once
    @push('scripts')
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
    @endpush
@endonce