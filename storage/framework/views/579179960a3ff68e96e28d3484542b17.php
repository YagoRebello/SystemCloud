<?php $__env->startSection('title', 'Planejar rota'); ?>
<?php $__env->startSection('subtitle', 'Monte a ordem de visitas e calcule o trajeto'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
    <?php if($routeError): ?>
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"><?php echo e($routeError); ?></div>
    <?php endif; ?>

    <div class="grid gap-4 xl:grid-cols-2">
        <div class="space-y-4">
            <?php if($plan): ?>
                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-medium text-slate-900"><?php echo e($plan->name); ?></div>
                            <?php if($plan->estimated_distance_meters): ?>
                                <div class="text-xs text-slate-500">
                                    <?php echo e(number_format($plan->estimated_distance_meters / 1000, 1, ',', '.')); ?> km ·
                                    <?php echo e(gmdate('H:i', $plan->estimated_duration_seconds)); ?> estimados
                                </div>
                            <?php else: ?>
                                <div class="text-xs text-slate-500">Distância ainda não calculada ou serviço indisponível.</div>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="<?php echo e(route('routes.recalculate', $plan)); ?>">
                            <?php echo csrf_field(); ?>
                            <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">Recalcular rota</button>
                        </form>
                    </div>

                    <ol class="mt-4 space-y-2" id="route-stops">
                        <?php $__currentLoopData = $plan->stops; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $stop): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-100 p-3 text-sm" data-stop-id="<?php echo e($stop->id); ?>">
                                <span class="font-mono text-xs text-slate-400"><?php echo e($stop->position); ?></span>
                                <div class="flex-1">
                                    <a href="<?php echo e(route('customers.show', $stop->customer)); ?>" class="font-medium text-blue-700"><?php echo e($stop->customer->displayName()); ?></a>
                                    <div class="text-xs text-slate-500"><?php echo e($stop->customer->neighborhood ?: '—'); ?> · <?php echo e($stop->customer->city ?: '—'); ?></div>
                                    <?php
                                        $routeStopMap = collect($mapStops)->firstWhere('position', $stop->position);
                                    ?>
                                    <?php if($routeStopMap['suspect'] ?? false): ?>
                                        <div class="mt-1 text-xs text-amber-800">Coordenada suspeita (longe do bairro). Veja no mapa ou corrija no cadastro.</div>
                                    <?php endif; ?>
                                    <?php if (isset($component)) { $__componentOriginal8c81617a70e11bcf247c4db924ab1b62 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.status-badge','data' => ['status' => $stop->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($stop->status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $attributes = $__attributesOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__attributesOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62)): ?>
<?php $component = $__componentOriginal8c81617a70e11bcf247c4db924ab1b62; ?>
<?php unset($__componentOriginal8c81617a70e11bcf247c4db924ab1b62); ?>
<?php endif; ?>
                                </div>
                                <?php if (isset($component)) { $__componentOriginal232d4a1d025439722cc2a6d3c15027a1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal232d4a1d025439722cc2a6d3c15027a1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.nav-buttons','data' => ['customer' => $stop->customer]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('nav-buttons'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['customer' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($stop->customer)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal232d4a1d025439722cc2a6d3c15027a1)): ?>
<?php $attributes = $__attributesOriginal232d4a1d025439722cc2a6d3c15027a1; ?>
<?php unset($__attributesOriginal232d4a1d025439722cc2a6d3c15027a1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal232d4a1d025439722cc2a6d3c15027a1)): ?>
<?php $component = $__componentOriginal232d4a1d025439722cc2a6d3c15027a1; ?>
<?php unset($__componentOriginal232d4a1d025439722cc2a6d3c15027a1); ?>
<?php endif; ?>
                                <?php if($stop->status === \App\Enums\VisitStatus::Pending): ?>
                                    <form method="POST" action="<?php echo e(route('routes.stops.complete', [$plan, $stop])); ?>">
                                        <?php echo csrf_field(); ?>
                                        <button class="rounded-lg bg-emerald-600 px-3 py-1 text-xs text-white">Concluir parada</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" action="<?php echo e(route('routes.stops.remove', [$plan, $stop->id])); ?>" onsubmit="return confirm('Remover este cliente da rota?')">
                                    <?php echo csrf_field(); ?>
                                    <button class="text-xs text-rose-600">Remover</button>
                                </form>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ol>

                    <form method="POST" action="<?php echo e(route('routes.sequence', $plan)); ?>" class="mt-3 flex gap-2">
                        <?php echo csrf_field(); ?>
                        <button type="button" id="save-order" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs text-white">Salvar ordem atual</button>
                    </form>
                </div>
            <?php endif; ?>

            <form method="GET" class="rounded-2xl border border-slate-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-slate-900">Filtrar clientes</h2>
                <div class="mt-3 grid gap-2 sm:grid-cols-2">
                    <input name="code" value="<?php echo e(request('code')); ?>" placeholder="Código do cliente" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    <select name="city" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Cidade</option>
                        <?php $__currentLoopData = $cities; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $city): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($city); ?>" <?php if(request('city') === $city): echo 'selected'; endif; ?>><?php echo e($city); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <select name="neighborhood" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Bairro</option>
                        <?php $__currentLoopData = $neighborhoods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $neighborhood): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($neighborhood); ?>" <?php if(request('neighborhood') === $neighborhood): echo 'selected'; endif; ?>><?php echo e($neighborhood); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                    <select name="region" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Região</option>
                        <?php $__currentLoopData = $regions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($region); ?>" <?php if(request('region') === $region): echo 'selected'; endif; ?>><?php echo e($region); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <label class="mt-2 flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="pending_only" value="1" <?php if(request()->boolean('pending_only', true)): echo 'checked'; endif; ?>>
                    Somente pendentes com coordenadas
                </label>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <?php if (isset($component)) { $__componentOriginal3828671100ddd8b95b5b00e5b5797f78 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3828671100ddd8b95b5b00e5b5797f78 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.use-my-location','data' => ['latValue' => $lat ?? null,'lngValue' => $lng ?? null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('use-my-location'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['lat-value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lat ?? null),'lng-value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lng ?? null)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3828671100ddd8b95b5b00e5b5797f78)): ?>
<?php $attributes = $__attributesOriginal3828671100ddd8b95b5b00e5b5797f78; ?>
<?php unset($__attributesOriginal3828671100ddd8b95b5b00e5b5797f78); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3828671100ddd8b95b5b00e5b5797f78)): ?>
<?php $component = $__componentOriginal3828671100ddd8b95b5b00e5b5797f78; ?>
<?php unset($__componentOriginal3828671100ddd8b95b5b00e5b5797f78); ?>
<?php endif; ?>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white">Aplicar filtros</button>
                    <a href="<?php echo e(route('routes.index')); ?>" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Limpar</a>
                    <?php if($hasGeo ?? false): ?>
                        <span class="text-xs text-slate-500">Lista ordenada pela sua localização</span>
                    <?php endif; ?>
                </div>
            </form>

            <form method="POST" action="<?php echo e(route('routes.store')); ?>" class="rounded-2xl border border-slate-200 bg-white p-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="filter_code" value="<?php echo e(request('code')); ?>">
                <input type="hidden" name="filter_city" value="<?php echo e(request('city')); ?>">
                <input type="hidden" name="filter_neighborhood" value="<?php echo e(request('neighborhood')); ?>">
                <input type="hidden" name="filter_region" value="<?php echo e(request('region')); ?>">
                <?php if(request()->boolean('pending_only', true)): ?>
                    <input type="hidden" name="pending_only" value="1">
                <?php endif; ?>
                <input type="hidden" name="origin_latitude" value="<?php echo e($lat); ?>">
                <input type="hidden" name="origin_longitude" value="<?php echo e($lng); ?>">
                <h2 class="text-sm font-semibold text-slate-900">Nova rota</h2>
                <p class="mt-1 text-xs text-slate-500">Selecione clientes com coordenadas (mapa). Ordem sugerida usa o primeiro cliente selecionado como referência.</p>

                <select name="order_mode" class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="manual">Ordem manual (como marcado)</option>
                    <option value="proximity">Mais próximo primeiro</option>
                    <option value="efficient">Vizinho mais próximo (greedy)</option>
                </select>

                <div class="mt-3 max-h-64 space-y-2 overflow-y-auto rounded-lg border border-slate-100 p-2">
                    <?php $__empty_1 = true; $__currentLoopData = $available; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $customer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="customer_ids[]" value="<?php echo e($customer->id); ?>" class="mt-1">
                            <span>
                                <?php if($customer->code): ?>
                                    <span class="font-mono text-xs text-slate-500"><?php echo e($customer->code); ?></span> ·
                                <?php endif; ?>
                                <?php echo e($customer->displayName()); ?>

                                <?php if(($hasGeo ?? false) && isset($customer->distance_km)): ?>
                                    <span class="text-xs font-medium text-sky-800"><?php echo e(number_format($customer->distance_km, 1, ',', '.')); ?> km</span>
                                <?php endif; ?>
                                <span class="text-xs text-slate-500">
                                    (<?php echo e(collect([$customer->neighborhood, $customer->region, $customer->city])->filter()->join(' · ') ?: '—'); ?>)
                                </span>
                            </span>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-sm text-slate-500">Nenhum cliente localizado disponível.</p>
                    <?php endif; ?>
                </div>
                <?php $__errorArgs = ['customer_ids'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> <p class="mt-1 text-xs text-rose-600"><?php echo e($message); ?></p> <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <button class="mt-4 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white">Planejar rota</button>
            </form>
        </div>

        <div>
            <div id="route-map" class="h-[28rem] overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 xl:h-full min-h-[20rem]"></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        const map = L.map('route-map').setView([-23.55, -46.63], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);

        const geometry = <?php echo json_encode($plan?->geometry, 15, 512) ?>;
        const stops = <?php echo json_encode($mapStops, 15, 512) ?>;

        const bounds = [];

        if (geometry?.coordinates?.length) {
            const latLngs = geometry.coordinates.map(c => [c[1], c[0]]);
            L.polyline(latLngs, { color: '#2563eb', weight: 4 }).addTo(map);
            latLngs.forEach(ll => bounds.push(ll));
        }

        stops.forEach(stop => {
            if (stop.lat == null || stop.lng == null) return;
            L.marker([stop.lat, stop.lng]).addTo(map).bindPopup(`${stop.position}. ${stop.name}`);
            bounds.push([stop.lat, stop.lng]);
        });

        if (bounds.length) map.fitBounds(bounds, { padding: [30, 30] });

        document.getElementById('save-order')?.addEventListener('click', () => {
            const form = document.getElementById('save-order').closest('form');
            [...form.querySelectorAll('input[name="ordered_ids[]"]')].forEach(el => el.remove());
            document.querySelectorAll('#route-stops [data-stop-id]').forEach(li => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ordered_ids[]';
                input.value = li.dataset.stopId;
                form.appendChild(input);
            });
            form.submit();
        });
    </script>
<?php $__env->stopPush(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /var/www/html/resources/views/routes/index.blade.php ENDPATH**/ ?>