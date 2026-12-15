<?php
    $q = $filters->query();
    $inr = fn ($v, int $decimals = 0) => '₹'.number_format((float) $v, $decimals);
    $num = fn ($v) => number_format((float) $v);
    $exportUrl = fn (string $section, array $extra = []) => route('admin.analytics.export', ['section' => $section] + $q + ['segment_by' => $dimension] + $extra);
    $storeName = $filters->franchiseId ? ($stores->firstWhere('id', $filters->franchiseId)?->name ?? 'Store') : 'All stores';
    $channelName = $filters->channel ? $channels[$filters->channel] : 'All channels';
    $period = $filters->from->format('d M Y').' – '.$filters->to->format('d M Y');
    $since = fn (?string $at) => $at ? \Carbon\Carbon::parse($at)->diffForHumans(['parts' => 1]) : '—';

    $icons = [
        'rupee' => 'M7 5h10M7 9h10M7 5c5 0 5 8 0 8l7 7',
        'cart' => 'M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.76L21 8H6m3 12.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm9 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
        'pill' => 'm10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7ZM8.5 8.5l7 7',
        'users' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1m20 0v-1a4 4 0 0 0-3-3.87M15 3.13a4 4 0 0 1 0 7.75M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
        'basket' => 'M5 9h14l-1.5 10a1 1 0 0 1-1 .9h-9a1 1 0 0 1-1-.9L5 9Zm4 0 3-5 3 5',
        'repeat' => 'M17 2l4 4-4 4M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4m14-1v2a3 3 0 0 1-3 3H3',
        'download' => 'M12 4v11m0 0 4-4m-4 4-4-4M5 20h14',
        'alert' => 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
    ];

    $stockBadge = fn (string $status) => match ($status) {
        'out' => ['badge-red', 'Out of stock'],
        'critical' => ['badge-amber', 'Under 7 days'],
        'low' => ['badge-lime', 'Under 14 days'],
        default => ['badge-sage', 'Empty shelf'],
    };
?>

<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => 'Analytics']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Analytics']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <script>
        function analyticsPage(config) {
            return {
                tab: config.tab,
                sheetUrl: config.sheetUrl,
                sheet: { open: false, loading: false, error: false, title: '', html: '' },
                request: 0,
                async openSheet(type, key, title) {
                    const ticket = ++this.request;
                    this.sheet = { open: true, loading: true, error: false, title, html: '' };
                    try {
                        const url = new URL(this.sheetUrl, window.location.origin);
                        url.searchParams.set('type', type);
                        url.searchParams.set('key', key);
                        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } });
                        if (!res.ok) throw new Error(res.status);
                        const html = await res.text();
                        if (ticket !== this.request) return;
                        this.sheet.html = html;
                    } catch (e) {
                        if (ticket === this.request) this.sheet.error = true;
                    }
                    if (ticket === this.request) {
                        this.sheet.loading = false;
                        this.$nextTick(() => this.$refs.sheetBody && (this.$refs.sheetBody.scrollTop = 0));
                    }
                },
                closeSheet() {
                    this.sheet.open = false;
                },
            };
        }
    </script>

    <div
        x-data="analyticsPage({ tab: <?php echo \Illuminate\Support\Js::from($tab)->toHtml() ?>, sheetUrl: <?php echo \Illuminate\Support\Js::from(route('admin.analytics.sheet', $q + ['segment_by' => $dimension]))->toHtml() ?> })"
        x-effect="document.body.classList.toggle('overflow-hidden', sheet.open)"
        @keydown.escape.window="closeSheet()"
    >
        <?php if (isset($component)) { $__componentOriginal669931dbfcf84c8dcb10beae4ba4d943 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.page-header','data' => ['title' => 'Sales & marketing analytics','highlight' => 'analytics','subtitle' => 'What sells, where, to whom - and what\'s about to run out. Every list opens into a detailed sheet and downloads as a spreadsheet.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Sales & marketing analytics','highlight' => 'analytics','subtitle' => 'What sells, where, to whom - and what\'s about to run out. Every list opens into a detailed sheet and downloads as a spreadsheet.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943)): ?>
<?php $attributes = $__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943; ?>
<?php unset($__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal669931dbfcf84c8dcb10beae4ba4d943)): ?>
<?php $component = $__componentOriginal669931dbfcf84c8dcb10beae4ba4d943; ?>
<?php unset($__componentOriginal669931dbfcf84c8dcb10beae4ba4d943); ?>
<?php endif; ?>

        
        <form method="GET" action="<?php echo e(route('admin.analytics.index')); ?>" class="glass mb-3 flex flex-wrap items-end gap-3 rounded-xl border p-4">
            <input type="hidden" name="tab" :value="tab" value="<?php echo e($tab); ?>">
            <input type="hidden" name="segment_by" value="<?php echo e($dimension); ?>">

            <?php if (isset($component)) { $__componentOriginal3120a395c696a63139d86f51747f76ab = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3120a395c696a63139d86f51747f76ab = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.date-range','data' => ['from' => $filters->from->toDateString(),'to' => $filters->to->toDateString(),'label' => 'Sold between']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.date-range'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['from' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($filters->from->toDateString()),'to' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($filters->to->toDateString()),'label' => 'Sold between']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3120a395c696a63139d86f51747f76ab)): ?>
<?php $attributes = $__attributesOriginal3120a395c696a63139d86f51747f76ab; ?>
<?php unset($__attributesOriginal3120a395c696a63139d86f51747f76ab); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3120a395c696a63139d86f51747f76ab)): ?>
<?php $component = $__componentOriginal3120a395c696a63139d86f51747f76ab; ?>
<?php unset($__componentOriginal3120a395c696a63139d86f51747f76ab); ?>
<?php endif; ?>

            <div>
                <label for="an-store" class="mb-1 block text-xs font-medium text-ink-muted">Store</label>
                <select id="an-store" name="franchise_id" onchange="this.form.requestSubmit()" class="h-[2.65rem] min-w-[13rem] rounded-xl border border-border bg-white/70 px-3 text-sm shadow-sm">
                    <option value="">All stores</option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $stores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $store): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <option value="<?php echo e($store->id); ?>" <?php if($filters->franchiseId === $store->id): echo 'selected'; endif; ?>>
                            <?php echo e($store->name); ?><?php echo e($store->type !== 'standard' ? ' · '.$store->typeLabel() : ''); ?>

                        </option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </select>
            </div>

            <div>
                <label for="an-channel" class="mb-1 block text-xs font-medium text-ink-muted">Channel</label>
                <select id="an-channel" name="channel" onchange="this.form.requestSubmit()" class="h-[2.65rem] min-w-[10rem] rounded-xl border border-border bg-white/70 px-3 text-sm shadow-sm">
                    <option value="">All channels</option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $channels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <option value="<?php echo e($key); ?>" <?php if($filters->channel === $key): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </select>
            </div>

            <button type="submit" class="h-[2.65rem] rounded-xl bg-primary-500 px-5 text-sm font-semibold text-white">Apply</button>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($filters->franchiseId || $filters->channel || request()->filled('from') || request()->filled('to')): ?>
                <a href="<?php echo e(route('admin.analytics.index', ['tab' => $tab])); ?>" class="h-[2.65rem] rounded-xl px-3 text-sm font-medium leading-[2.65rem] text-ink-muted hover:text-ink">Reset</a>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </form>
        <p class="mb-5 text-xs text-ink-muted">
            <span class="font-semibold text-ink"><?php echo e($period); ?></span> · <?php echo e($filters->days()); ?> <?php echo e(Str::plural('day', $filters->days())); ?> · <?php echo e($storeName); ?> · <?php echo e($channelName); ?>.
            Sales are paid product orders that weren't cancelled or refunded, counted on the day they were placed. Changes compare with the <?php echo e($filters->days()); ?> days before.
        </p>

        <?php if (isset($component)) { $__componentOriginal799adf1d5fd6d69491c47dad766b0a7d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal799adf1d5fd6d69491c47dad766b0a7d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.tabs','data' => ['tabs' => $tabs,'active' => $tab,'class' => 'mb-6']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.tabs'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['tabs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tabs),'active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tab),'class' => 'mb-6']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal799adf1d5fd6d69491c47dad766b0a7d)): ?>
<?php $attributes = $__attributesOriginal799adf1d5fd6d69491c47dad766b0a7d; ?>
<?php unset($__attributesOriginal799adf1d5fd6d69491c47dad766b0a7d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal799adf1d5fd6d69491c47dad766b0a7d)): ?>
<?php $component = $__componentOriginal799adf1d5fd6d69491c47dad766b0a7d; ?>
<?php unset($__componentOriginal799adf1d5fd6d69491c47dad766b0a7d); ?>
<?php endif; ?>

        
        
        
        <section x-show="tab === 'overview'" <?php if($tab !== 'overview'): ?> x-cloak <?php endif; ?> class="space-y-6">
            <div class="list-rise grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Revenue','value' => $inr($overview['revenue']),'icon' => $icons['rupee'],'tone' => 'emerald']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Revenue','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($inr($overview['revenue'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['rupee']),'tone' => 'emerald']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php if (isset($component)) { $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.delta','data' => ['value' => $overview['revenueChange']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.delta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['revenueChange'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $attributes = $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $component = $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Orders','value' => $num($overview['orders']),'icon' => $icons['cart'],'tone' => 'mint']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Orders','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($num($overview['orders'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['cart']),'tone' => 'mint']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php if (isset($component)) { $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.delta','data' => ['value' => $overview['ordersChange']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.delta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['ordersChange'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $attributes = $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $component = $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Medicines sold (units)','value' => $num($overview['units']),'icon' => $icons['pill'],'tone' => 'lime']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Medicines sold (units)','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($num($overview['units'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['pill']),'tone' => 'lime']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php if (isset($component)) { $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.delta','data' => ['value' => $overview['unitsChange']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.delta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['unitsChange'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $attributes = $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $component = $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Customers','value' => $num($overview['customers']),'icon' => $icons['users'],'tone' => 'forest']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Customers','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($num($overview['customers'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['users']),'tone' => 'forest']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                    <?php if (isset($component)) { $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.delta','data' => ['value' => $overview['customersChange']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.delta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['customersChange'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $attributes = $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $component = $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Average order value','value' => $inr($overview['aov'], 2),'icon' => $icons['basket'],'tone' => 'emerald','hint' => 'Revenue ÷ orders in this period']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Average order value','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($inr($overview['aov'], 2)),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['basket']),'tone' => 'emerald','hint' => 'Revenue ÷ orders in this period']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Repeat customers','value' => $customers['repeatRate'].'%','icon' => $icons['repeat'],'tone' => 'mint','hint' => $num($customers['repeat']).' of '.$num($customers['total']).' customers ordered 2+ times']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Repeat customers','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customers['repeatRate'].'%'),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['repeat']),'tone' => 'mint','hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($num($customers['repeat']).' of '.$num($customers['total']).' customers ordered 2+ times')]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <div class="mb-2 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base font-semibold">Sales per <?php echo e($overview['trend']['granularity']); ?></h3>
                        <p class="text-xs text-ink-muted">Revenue of orders placed each <?php echo e($overview['trend']['granularity']); ?>. Hover a column for orders.</p>
                    </div>
                    <a href="<?php echo e($exportUrl('trend')); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <?php if (isset($component)) { $__componentOriginalce2297b054c1b1f944223ff412f7d915 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce2297b054c1b1f944223ff412f7d915 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.revenue-chart','data' => ['series' => $overview['trend'],'empty' => 'No sales in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.revenue-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['series' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['trend']),'empty' => 'No sales in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce2297b054c1b1f944223ff412f7d915)): ?>
<?php $attributes = $__attributesOriginalce2297b054c1b1f944223ff412f7d915; ?>
<?php unset($__attributesOriginalce2297b054c1b1f944223ff412f7d915); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce2297b054c1b1f944223ff412f7d915)): ?>
<?php $component = $__componentOriginalce2297b054c1b1f944223ff412f7d915; ?>
<?php unset($__componentOriginalce2297b054c1b1f944223ff412f7d915); ?>
<?php endif; ?>
            </div>

            <div class="grid items-start gap-6 lg:grid-cols-3">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">Revenue by store</h3>
                    <p class="mb-3 text-xs text-ink-muted">Head office and every franchise.</p>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Revenue by store','rows' => $overview['stores']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'sub' => $r['type'] === \App\Models\Franchise::TYPE_SUPER ? 'Super franchise' : null,
                        'tip' => [$num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Revenue by store','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['stores']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'sub' => $r['type'] === \App\Models\Franchise::TYPE_SUPER ? 'Super franchise' : null,
                        'tip' => [$num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ]))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="mb-3 font-display text-base font-semibold">Revenue by channel</h3>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Revenue by channel','ranked' => false,'rows' => $overview['channels']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'tip' => [$num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Revenue by channel','ranked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($overview['channels']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'tip' => [$num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ]))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">New vs returning</h3>
                    <p class="mb-3 text-xs text-ink-muted">Registered customers - new means their first-ever order was in this period.</p>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'New vs returning customers','ranked' => false,'rows' => [
                        ['label' => 'Returning customers', 'value' => $overview['returningCustomers'], 'display' => $num($overview['returningCustomers'])],
                        ['label' => 'New customers', 'value' => $overview['newCustomers'], 'display' => $num($overview['newCustomers'])],
                    ],'empty' => 'No registered customers ordered in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'New vs returning customers','ranked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
                        ['label' => 'Returning customers', 'value' => $overview['returningCustomers'], 'display' => $num($overview['returningCustomers'])],
                        ['label' => 'New customers', 'value' => $overview['newCustomers'], 'display' => $num($overview['newCustomers'])],
                    ]),'empty' => 'No registered customers ordered in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="font-display text-base font-semibold">Top 5 medicines</h3>
                        <button type="button" @click="tab = 'medicines'" class="text-xs font-semibold text-primary-600 hover:text-primary-700">All medicines &rarr;</button>
                    </div>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Top 5 medicines by units','rows' => $medicines->take(5)->map(fn ($r) => [
                        'label' => $r['name'],
                        'value' => $r['units'],
                        'display' => $num($r['units']).' units',
                        'tip' => [$inr($r['revenue']).' revenue', $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                    ])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Top 5 medicines by units','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($medicines->take(5)->map(fn ($r) => [
                        'label' => $r['name'],
                        'value' => $r['units'],
                        'display' => $num($r['units']).' units',
                        'tip' => [$inr($r['revenue']).' revenue', $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                    ]))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="font-display text-base font-semibold">Top 5 areas</h3>
                        <button type="button" @click="tab = 'areas'" class="text-xs font-semibold text-primary-600 hover:text-primary-700">All areas &rarr;</button>
                    </div>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Top 5 areas by orders','rows' => $areas->take(5)->map(fn ($r) => [
                        'label' => $r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode'],
                        'sub' => $r['city'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['value']).' revenue', $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'area', 'key' => $r['pincode'], 'title' => ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : '')],
                    ])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Top 5 areas by orders','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($areas->take(5)->map(fn ($r) => [
                        'label' => $r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode'],
                        'sub' => $r['city'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['value']).' revenue', $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'area', 'key' => $r['pincode'], 'title' => ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : '')],
                    ]))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
            </div>
        </section>

        
        
        
        <section x-show="tab === 'medicines'" <?php if($tab !== 'medicines'): ?> x-cloak <?php endif; ?> class="space-y-6">
            <div class="grid gap-6 lg:grid-cols-5">
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-3" x-data="{ rank: 'units' }">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display text-base font-semibold">Best-selling medicines</h3>
                            <p class="text-xs text-ink-muted">Top 10 - tap one for where it sells and who buys it.</p>
                        </div>
                        <div class="flex rounded-lg border border-border bg-white/60 p-0.5 text-xs font-semibold" role="group" aria-label="Rank by">
                            <button type="button" @click="rank = 'units'" :class="rank === 'units' ? 'bg-primary-500 text-white shadow' : 'text-ink-muted hover:text-ink'" class="rounded-md px-3 py-1.5 transition">Units</button>
                            <button type="button" @click="rank = 'revenue'" :class="rank === 'revenue' ? 'bg-primary-500 text-white shadow' : 'text-ink-muted hover:text-ink'" class="rounded-md px-3 py-1.5 transition">Revenue</button>
                        </div>
                    </div>
                    <div x-show="rank === 'units'">
                        <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Top 10 medicines by units sold','rows' => $medicines->take(10)->map(fn ($r) => [
                            'label' => $r['name'],
                            'sub' => $r['category'],
                            'value' => $r['units'],
                            'display' => $num($r['units']).' units',
                            'tip' => [$inr($r['revenue']).' revenue', $num($r['orders']).' '.Str::plural('order', $r['orders']).' · '.$num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                            'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                        ]),'empty' => 'No medicines sold in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Top 10 medicines by units sold','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($medicines->take(10)->map(fn ($r) => [
                            'label' => $r['name'],
                            'sub' => $r['category'],
                            'value' => $r['units'],
                            'display' => $num($r['units']).' units',
                            'tip' => [$inr($r['revenue']).' revenue', $num($r['orders']).' '.Str::plural('order', $r['orders']).' · '.$num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                            'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                        ])),'empty' => 'No medicines sold in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                    </div>
                    <div x-show="rank === 'revenue'" x-cloak>
                        <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Top 10 medicines by revenue','rows' => $medicinesByRevenue->map(fn ($r) => [
                            'label' => $r['name'],
                            'sub' => $r['category'],
                            'value' => $r['revenue'],
                            'display' => $inr($r['revenue']),
                            'tip' => [$num($r['units']).' units', $num($r['orders']).' '.Str::plural('order', $r['orders']).' · '.$num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                            'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                        ]),'empty' => 'No medicines sold in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Top 10 medicines by revenue','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($medicinesByRevenue->map(fn ($r) => [
                            'label' => $r['name'],
                            'sub' => $r['category'],
                            'value' => $r['revenue'],
                            'display' => $inr($r['revenue']),
                            'tip' => [$num($r['units']).' units', $num($r['orders']).' '.Str::plural('order', $r['orders']).' · '.$num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                            'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                        ])),'empty' => 'No medicines sold in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                    </div>
                </div>

                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-2">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display text-base font-semibold">Revenue by category</h3>
                            <p class="text-xs text-ink-muted">Sub-categories roll up into their main category.</p>
                        </div>
                        <a href="<?php echo e($exportUrl('categories')); ?>" class="rounded-lg border border-border p-1.5 text-primary-700" title="Download sheet" aria-label="Download categories sheet">
                            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Revenue by category','rows' => $categories->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'tip' => [$num($r['units']).' units', $num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Revenue by category','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($categories->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'tip' => [$num($r['units']).' units', $num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ]))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="font-display text-base font-semibold">All medicines, ranked</h3>
                        <p class="text-xs text-ink-muted">Top <?php echo e($medicines->count()); ?> by units sold. The download has every medicine.</p>
                    </div>
                    <a href="<?php echo e($exportUrl('medicines')); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">#</th>
                                <th class="px-3 py-2.5">Medicine</th>
                                <th class="px-3 py-2.5">Category</th>
                                <th class="px-3 py-2.5 text-right">Units</th>
                                <th class="px-3 py-2.5 text-right">Revenue</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Customers</th>
                                <th class="px-5 py-2.5 text-right">vs previous</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $medicines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('medicine', <?php echo \Illuminate\Support\Js::from((string) $r['id'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($r['name'])->toHtml() ?>)">
                                    <td class="px-5 py-2.5 font-code text-xs text-ink-muted"><?php echo e($r['rank']); ?></td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" class="text-left font-medium text-ink hover:text-primary-700" @click.stop="openSheet('medicine', <?php echo \Illuminate\Support\Js::from((string) $r['id'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($r['name'])->toHtml() ?>)"><?php echo e($r['name']); ?></button>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r['rx']): ?>
                                            <span class="badge badge-plain badge-mint ml-1 align-middle">Rx</span>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs text-ink-muted"><?php echo e($r['category']); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs font-semibold"><?php echo e($num($r['units'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($inr($r['revenue'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($num($r['orders'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($num($r['customers'])); ?></td>
                                    <td class="px-5 py-2.5 text-right text-xs">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r['growth'] === null): ?>
                                            <span class="badge badge-plain badge-lime">New</span>
                                        <?php else: ?>
                                            <?php if (isset($component)) { $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.delta','data' => ['value' => $r['growth'],'suffix' => '','class' => 'justify-end']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.delta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['growth']),'suffix' => '','class' => 'justify-end']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $attributes = $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $component = $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-ink-muted">No medicines sold in this period.</td></tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        
        
        
        <section x-show="tab === 'areas'" <?php if($tab !== 'areas'): ?> x-cloak <?php endif; ?> class="space-y-6">
            <div class="grid gap-6 lg:grid-cols-5">
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-3">
                    <h3 class="font-display text-base font-semibold">Areas that order the most</h3>
                    <p class="mb-3 text-xs text-ink-muted">By delivery pincode. Pickup and walk-in orders count at the store's own pincode.</p>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Top 10 pincodes by orders','rows' => $areas->take(10)->map(fn ($r) => [
                        'label' => $r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode'],
                        'sub' => $r['city'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['value']).' revenue · avg '.$inr($r['aov']), $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'area', 'key' => $r['pincode'], 'title' => ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : '')],
                    ]),'empty' => 'No orders in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Top 10 pincodes by orders','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($areas->take(10)->map(fn ($r) => [
                        'label' => $r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode'],
                        'sub' => $r['city'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['value']).' revenue · avg '.$inr($r['aov']), $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'area', 'key' => $r['pincode'], 'title' => ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : '')],
                    ])),'empty' => 'No orders in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-2">
                    <h3 class="mb-3 font-display text-base font-semibold">Orders by city</h3>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Orders by city','rows' => $cities->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']),
                        'tip' => [$inr($r['value']).' revenue'],
                    ])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Orders by city','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($cities->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']),
                        'tip' => [$inr($r['value']).' revenue'],
                    ]))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="font-display text-base font-semibold">All areas</h3>
                        <p class="text-xs text-ink-muted">Top <?php echo e($areas->count()); ?> pincodes. "At store" is pickup and walk-in orders counted at the store's pincode.</p>
                    </div>
                    <a href="<?php echo e($exportUrl('areas')); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">#</th>
                                <th class="px-3 py-2.5">Pincode</th>
                                <th class="px-3 py-2.5">City</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Revenue</th>
                                <th class="px-3 py-2.5 text-right">Customers</th>
                                <th class="px-3 py-2.5 text-right">Avg order</th>
                                <th class="px-3 py-2.5 text-right">At store</th>
                                <th class="px-5 py-2.5 text-right">vs previous</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $areas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <?php $areaTitle = ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : ''); ?>
                                <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('area', <?php echo \Illuminate\Support\Js::from($r['pincode'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($areaTitle)->toHtml() ?>)">
                                    <td class="px-5 py-2.5 font-code text-xs text-ink-muted"><?php echo e($r['rank']); ?></td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" class="font-code font-semibold text-ink hover:text-primary-700" @click.stop="openSheet('area', <?php echo \Illuminate\Support\Js::from($r['pincode'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($areaTitle)->toHtml() ?>)"><?php echo e($r['pincode'] === 'Unknown' ? 'Not recorded' : $r['pincode']); ?></button>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs"><?php echo e($r['city'] ?: '—'); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs font-semibold"><?php echo e($num($r['orders'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($inr($r['value'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($num($r['customers'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($inr($r['aov'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($num($r['atStore'])); ?></td>
                                    <td class="px-5 py-2.5 text-right text-xs">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r['growth'] === null): ?>
                                            <span class="badge badge-plain badge-lime">New</span>
                                        <?php else: ?>
                                            <?php if (isset($component)) { $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.delta','data' => ['value' => $r['growth'],'suffix' => '','class' => 'justify-end']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.delta'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['growth']),'suffix' => '','class' => 'justify-end']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $attributes = $__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__attributesOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae)): ?>
<?php $component = $__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae; ?>
<?php unset($__componentOriginalea57b8db3ff118b6b10c9e600b41f9ae); ?>
<?php endif; ?>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr><td colspan="9" class="px-5 py-10 text-center text-sm text-ink-muted">No orders in this period.</td></tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        
        
        
        <section x-show="tab === 'customers'" <?php if($tab !== 'customers'): ?> x-cloak <?php endif; ?> class="space-y-6">
            <div class="list-rise grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Customers','value' => $num($customers['total']),'icon' => $icons['users'],'hint' => 'Registered, plus walk-ins who gave a phone number']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Customers','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($num($customers['total'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['users']),'hint' => 'Registered, plus walk-ins who gave a phone number']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Repeat customers','value' => $num($customers['repeat']),'icon' => $icons['repeat'],'tone' => 'mint','hint' => $customers['repeatRate'].'% ordered 2+ times']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Repeat customers','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($num($customers['repeat'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['repeat']),'tone' => 'mint','hint' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customers['repeatRate'].'% ordered 2+ times')]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Orders per customer','value' => number_format($customers['avgOrders'], 2),'icon' => $icons['cart'],'tone' => 'lime','hint' => 'Average in this period']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Orders per customer','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(number_format($customers['avgOrders'], 2)),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['cart']),'tone' => 'lime','hint' => 'Average in this period']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
                <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Spend per customer','value' => $inr($customers['avgSpend']),'icon' => $icons['rupee'],'tone' => 'forest','hint' => 'Average in this period']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Spend per customer','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($inr($customers['avgSpend'])),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icons['rupee']),'tone' => 'forest','hint' => 'Average in this period']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $attributes = $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__attributesOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e)): ?>
<?php $component = $__componentOriginal1ffe72d90391b1d91ce283034d347f7e; ?>
<?php unset($__componentOriginal1ffe72d90391b1d91ce283034d347f7e); ?>
<?php endif; ?>
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-2">
                    <h3 class="font-display text-base font-semibold">How often customers order</h3>
                    <p class="mb-3 text-xs text-ink-muted">Customers by number of orders in this period.</p>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Customers by number of orders','ranked' => false,'rows' => $customers['distribution']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $num($r['value']).' '.Str::plural('customer', $r['value']),
                    ]),'empty' => 'No customers in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Customers by number of orders','ranked' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(false),'rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customers['distribution']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $num($r['value']).' '.Str::plural('customer', $r['value']),
                    ])),'empty' => 'No customers in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-3">
                    <h3 class="font-display text-base font-semibold">Most repeat orders</h3>
                    <p class="mb-3 text-xs text-ink-muted">Tap a customer for their regular medicines and order history.</p>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Top 10 customers by orders','rows' => $customers['rows']->take(10)->map(fn ($r) => [
                        'label' => $r['name'],
                        'sub' => $r['type'] === 'walk-in' ? 'Walk-in' : $r['favourite'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['revenue']).' spent', 'Last order '.$since($r['lastAt'])],
                        'sheet' => ['type' => 'customer', 'key' => $r['key'], 'title' => $r['name']],
                    ]),'empty' => 'No customers in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Top 10 customers by orders','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($customers['rows']->take(10)->map(fn ($r) => [
                        'label' => $r['name'],
                        'sub' => $r['type'] === 'walk-in' ? 'Walk-in' : $r['favourite'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['revenue']).' spent', 'Last order '.$since($r['lastAt'])],
                        'sheet' => ['type' => 'customer', 'key' => $r['key'], 'title' => $r['name']],
                    ])),'empty' => 'No customers in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="font-display text-base font-semibold">Customers by repeat orders</h3>
                        <p class="text-xs text-ink-muted">Top <?php echo e($customers['rows']->count()); ?> of <?php echo e($num($customers['total'])); ?>. The download has everyone, with phone numbers for campaigns.</p>
                    </div>
                    <a href="<?php echo e($exportUrl('customers')); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">#</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Mobile</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Spend</th>
                                <th class="px-3 py-2.5 text-right">Avg order</th>
                                <th class="px-3 py-2.5">Buys most</th>
                                <th class="px-5 py-2.5 text-right">Last order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $customers['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('customer', <?php echo \Illuminate\Support\Js::from($r['key'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($r['name'])->toHtml() ?>)">
                                    <td class="px-5 py-2.5 font-code text-xs text-ink-muted"><?php echo e($r['rank']); ?></td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" class="text-left font-medium text-ink hover:text-primary-700" @click.stop="openSheet('customer', <?php echo \Illuminate\Support\Js::from($r['key'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($r['name'])->toHtml() ?>)"><?php echo e($r['name']); ?></button>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r['type'] === 'walk-in'): ?>
                                            <span class="badge badge-plain badge-sage ml-1 align-middle">Walk-in</span>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5 font-code text-xs"><?php echo e($r['mobile']); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs font-semibold"><?php echo e($num($r['orders'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($inr($r['revenue'])); ?></td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($inr($r['aov'])); ?></td>
                                    <td class="px-3 py-2.5 text-xs"><?php echo e($r['favourite'] ?? '—'); ?></td>
                                    <td class="px-5 py-2.5 text-right text-xs text-ink-muted"><?php echo e($since($r['lastAt'])); ?></td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-ink-muted">No customers in this period.</td></tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        
        
        
        <section x-show="tab === 'stock'" <?php if($tab !== 'stock'): ?> x-cloak <?php endif; ?> class="space-y-6" x-data="{ show: 'all' }">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($stockRisk['skippedSuper']): ?>
                <div class="rounded-xl border border-border bg-canvas-raised px-5 py-10 text-center text-sm text-ink-muted">
                    This is a super franchise - its shelves never run out, so there's nothing to alert on. Pick another store or "All stores".
                </div>
            <?php else: ?>
                <div class="grid gap-4 sm:grid-cols-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [['out', 'Out of stock', 'Selling, but nothing left on the shelf'], ['critical', 'Under 7 days', 'Will run out within a week at this pace'], ['low', 'Under 14 days', 'Will run out within two weeks']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$status, $label, $hint]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <?php [$badgeClass] = $stockBadge($status); ?>
                        <button
                            type="button"
                            @click="show = show === '<?php echo e($status); ?>' ? 'all' : '<?php echo e($status); ?>'"
                            :class="show === '<?php echo e($status); ?>' && 'ring-2 ring-primary-400'"
                            class="card-lift rounded-xl border border-border bg-canvas-raised p-5 text-left"
                        >
                            <span class="badge badge-plain badge-dot <?php echo e($badgeClass); ?>"><?php echo e($label); ?></span>
                            <span class="mt-3 block font-display text-3xl font-semibold"><?php echo e($num($stockRisk['counts'][$status])); ?></span>
                            <span class="mt-1 block text-xs text-ink-muted"><?php echo e($hint); ?></span>
                        </button>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </div>

                <div class="rounded-xl border border-border bg-canvas-raised">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="max-w-2xl">
                            <h3 class="font-display text-base font-semibold">Medicines going out of stock</h3>
                            <p class="text-xs text-ink-muted">
                                Days of cover = available now ÷ average daily sales over the selected period, per store. Reorder covers the next 30 days.
                                Head office never blocks a sale, but its shelf is what you restock through head office purchase orders. Super franchises are left out - they never run out.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="<?php echo e(route('admin.head-office.purchase-orders.create')); ?>" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">New head office PO</a>
                            <a href="<?php echo e($exportUrl('stock')); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                                <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Download sheet
                            </a>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 px-5 pb-3 text-xs font-semibold">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['all' => 'All', 'out' => 'Out of stock', 'critical' => 'Under 7 days', 'low' => 'Under 14 days', 'depleted' => 'Empty shelf']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <button type="button" @click="show = '<?php echo e($key); ?>'" :class="show === '<?php echo e($key); ?>' ? 'bg-primary-500 text-white shadow' : 'bg-white/60 text-ink-muted hover:text-ink'" class="rounded-full border border-border px-3 py-1 transition"><?php echo e($label); ?></button>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide">
                                    <th class="px-5 py-2.5">Status</th>
                                    <th class="px-3 py-2.5">Medicine</th>
                                    <th class="px-3 py-2.5">Store</th>
                                    <th class="px-3 py-2.5 text-right">Available</th>
                                    <th class="px-3 py-2.5 text-right">Sold</th>
                                    <th class="px-3 py-2.5 text-right">Per day</th>
                                    <th class="px-3 py-2.5">Cover (of 30 days)</th>
                                    <th class="px-5 py-2.5 text-right">Reorder</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $stockRisk['rows']->take(300); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                    <?php
                                        [$badgeClass, $badgeLabel] = $stockBadge($r['status']);
                                        $coverPct = $r['cover'] === null ? 0 : min($r['cover'] / 30 * 100, 100);
                                        $meter = match ($r['status']) { 'out' => 'bg-danger-500', 'critical' => 'bg-honey-500', 'low' => 'bg-lime-400', default => 'bg-sage-400' };
                                    ?>
                                    <tr x-show="show === 'all' || show === '<?php echo e($r['status']); ?>'">
                                        <td class="px-5 py-2.5"><span class="badge badge-plain badge-dot <?php echo e($badgeClass); ?>"><?php echo e($badgeLabel); ?></span></td>
                                        <td class="px-3 py-2.5">
                                            <button type="button" class="text-left font-medium text-ink hover:text-primary-700" @click="openSheet('medicine', <?php echo \Illuminate\Support\Js::from((string) $r['productId'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($r['name'])->toHtml() ?>)"><?php echo e($r['name']); ?></button>
                                            <span class="block text-[11px] text-ink-muted"><?php echo e($r['category']); ?></span>
                                        </td>
                                        <td class="px-3 py-2.5 text-xs"><?php echo e($r['store']); ?></td>
                                        <td class="px-3 py-2.5 text-right font-code text-xs font-semibold"><?php echo e($num($r['available'])); ?></td>
                                        <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e($num($r['units'])); ?></td>
                                        <td class="px-3 py-2.5 text-right font-code text-xs"><?php echo e(rtrim(rtrim(number_format($r['daily'], 2), '0'), '.')); ?></td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="block h-2 w-24 overflow-hidden rounded-r-[4px] bg-primary-900/[0.06]" aria-hidden="true">
                                                    <span class="bar-grow-x block h-full rounded-r-[4px] <?php echo e($meter); ?>" style="width: <?php echo e($coverPct); ?>%"></span>
                                                </span>
                                                <span class="whitespace-nowrap font-code text-xs text-ink"><?php echo e($r['cover'] === null ? '—' : rtrim(rtrim(number_format($r['cover'], 1), '0'), '.').' days'); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-2.5 text-right font-code text-xs font-semibold"><?php echo e($r['reorder'] > 0 ? $num($r['reorder']) : '—'); ?></td>
                                    </tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                    <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-ink-muted">Nothing is running low at the current pace of sales.</td></tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($stockRisk['rows']->count() > 300): ?>
                        <p class="border-t border-border px-5 py-3 text-xs text-ink-muted">Showing the 300 most urgent of <?php echo e($num($stockRisk['rows']->count())); ?>. Download the sheet for the full list.</p>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </section>

        
        
        
        <section x-show="tab === 'segments'" <?php if($tab !== 'segments'): ?> x-cloak <?php endif; ?> class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-2xl text-sm text-ink-muted">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dimension === 'category'): ?>
                        Each customer goes into the medicine category they order most often (ties go to the one they spend more on). "Also buy" counts everyone who bought from the category at all - the wider audience for a campaign.
                    <?php else: ?>
                        Customers split by whether they buy prescription medicines, over-the-counter products, or both.
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </p>
                <div class="flex rounded-xl border border-border bg-white/60 p-1 text-xs font-semibold" role="group" aria-label="Segment customers by">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $dimensions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <a
                            href="<?php echo e(route('admin.analytics.index', $q + ['tab' => 'segments', 'segment_by' => $key])); ?>"
                            class="rounded-lg px-3 py-1.5 transition <?php echo e($dimension === $key ? 'bg-primary-500 text-white shadow' : 'text-ink-muted hover:text-ink'); ?>"
                            <?php if($dimension === $key): ?> aria-current="true" <?php endif; ?>
                        ><?php echo e($label); ?></a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </div>
            </div>

            <?php $segmentRows = $segments['segments']; ?>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="mb-3 font-display text-base font-semibold">Customers per segment</h3>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Customers per segment','rows' => $segmentRows->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['customers'],
                        'display' => $num($r['customers']).' '.Str::plural('customer', $r['customers']),
                        'tip' => array_filter([$dimension === 'category' ? $num($r['reach']).' bought from it at all' : null, $num($r['repeat']).' repeat']),
                        'sheet' => ['type' => 'segment', 'key' => $r['key'], 'title' => $r['label']],
                    ]),'empty' => 'No customers in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Customers per segment','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($segmentRows->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['customers'],
                        'display' => $num($r['customers']).' '.Str::plural('customer', $r['customers']),
                        'tip' => array_filter([$dimension === 'category' ? $num($r['reach']).' bought from it at all' : null, $num($r['repeat']).' repeat']),
                        'sheet' => ['type' => 'segment', 'key' => $r['key'], 'title' => $r['label']],
                    ])),'empty' => 'No customers in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="mb-3 font-display text-base font-semibold">Spend per customer</h3>
                    <?php if (isset($component)) { $__componentOriginal3b446f9678a28ff4413a9d491254d045 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3b446f9678a28ff4413a9d491254d045 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.bar-list','data' => ['label' => 'Average spend per customer, by segment','rows' => $segmentRows->sortByDesc('avgSpend')->values()->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['avgSpend'],
                        'display' => $inr($r['avgSpend']),
                        'tip' => [$inr($r['value']).' total', number_format($r['avgOrders'], 1).' orders each on average'],
                        'sheet' => ['type' => 'segment', 'key' => $r['key'], 'title' => $r['label']],
                    ]),'empty' => 'No customers in this period.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.bar-list'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Average spend per customer, by segment','rows' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($segmentRows->sortByDesc('avgSpend')->values()->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['avgSpend'],
                        'display' => $inr($r['avgSpend']),
                        'tip' => [$inr($r['value']).' total', number_format($r['avgOrders'], 1).' orders each on average'],
                        'sheet' => ['type' => 'segment', 'key' => $r['key'], 'title' => $r['label']],
                    ])),'empty' => 'No customers in this period.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $attributes = $__attributesOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__attributesOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3b446f9678a28ff4413a9d491254d045)): ?>
<?php $component = $__componentOriginal3b446f9678a28ff4413a9d491254d045; ?>
<?php unset($__componentOriginal3b446f9678a28ff4413a9d491254d045); ?>
<?php endif; ?>
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <h3 class="font-display text-base font-semibold">Segments</h3>
                <a href="<?php echo e($exportUrl('segments')); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                    <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Download summary
                </a>
            </div>
            <div class="list-rise grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $segmentRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <div class="card-lift flex flex-col rounded-xl border border-border bg-canvas-raised p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h4 class="font-display text-lg font-semibold leading-tight"><?php echo e($r['label']); ?></h4>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($r['loyal']): ?>
                                <span class="badge badge-plain badge-emerald" title="Spend 70%+ of their money in this category"><?php echo e($num($r['loyal'])); ?> loyal</span>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <div>
                                <dt class="text-xs text-ink-muted">Customers</dt>
                                <dd class="font-display text-xl font-semibold"><?php echo e($num($r['customers'])); ?></dd>
                            </div>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dimension === 'category'): ?>
                                <div>
                                    <dt class="text-xs text-ink-muted">Also buy it</dt>
                                    <dd class="font-display text-xl font-semibold"><?php echo e($num($r['reach'])); ?></dd>
                                </div>
                            <?php else: ?>
                                <div>
                                    <dt class="text-xs text-ink-muted">Repeat</dt>
                                    <dd class="font-display text-xl font-semibold"><?php echo e($num($r['repeat'])); ?></dd>
                                </div>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <div>
                                <dt class="text-xs text-ink-muted">Revenue</dt>
                                <dd class="font-code text-sm font-semibold"><?php echo e($inr($r['value'])); ?></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-ink-muted">Avg spend · orders</dt>
                                <dd class="font-code text-sm font-semibold"><?php echo e($inr($r['avgSpend'])); ?> · <?php echo e(number_format($r['avgOrders'], 1)); ?></dd>
                            </div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-border pt-4">
                            <button type="button" @click="openSheet('segment', <?php echo \Illuminate\Support\Js::from($r['key'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($r['label'])->toHtml() ?>)" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white">Open segment</button>
                            <a href="<?php echo e($exportUrl('segment', ['key' => $r['key']])); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                                <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Customer list
                            </a>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dimension === 'category' && $r['reach'] > $r['customers']): ?>
                                <a href="<?php echo e($exportUrl('segment', ['key' => $r['key'], 'audience' => 1])); ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700" title="Everyone who bought from <?php echo e($r['label']); ?>">
                                    <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="<?php echo e($icons['download']); ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    Whole audience
                                </a>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </div>
                    </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <p class="rounded-xl border border-dashed border-border px-5 py-10 text-center text-sm text-ink-muted md:col-span-2 xl:col-span-3">No customers in this period.</p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </section>

        
        
        
        
        <template x-teleport="body">
            <div x-show="sheet.open" x-cloak class="fixed inset-0 z-[70] flex justify-end" role="dialog" aria-modal="true" :aria-label="sheet.title">
                <div
                    class="absolute inset-0 bg-forest-950/30 backdrop-blur-[2px]"
                    @click="closeSheet()"
                    x-show="sheet.open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                ></div>
                <aside
                    class="sheet-panel relative flex h-full w-full max-w-2xl flex-col border-l border-white/80"
                    x-show="sheet.open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                        <div class="min-w-0">
                            <p class="text-[10.5px] font-semibold uppercase tracking-[0.14em] text-ink-muted"><?php echo e($period); ?> · <?php echo e($storeName); ?> · <?php echo e($channelName); ?></p>
                            <h3 class="mt-0.5 truncate font-display text-xl font-semibold" x-text="sheet.title"></h3>
                        </div>
                        <button type="button" @click="closeSheet()" class="rounded-lg p-2 text-ink-muted transition hover:bg-primary-50 hover:text-ink" aria-label="Close">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </button>
                    </header>
                    <div class="flex-1 overflow-y-auto px-6 py-5" x-ref="sheetBody">
                        <div x-show="sheet.loading" class="space-y-4" aria-live="polite">
                            <span class="sr-only">Loading…</span>
                            <div class="grid grid-cols-3 gap-3">
                                <div class="shimmer h-20 rounded-xl"></div>
                                <div class="shimmer h-20 rounded-xl"></div>
                                <div class="shimmer h-20 rounded-xl"></div>
                            </div>
                            <div class="shimmer h-56 rounded-xl"></div>
                            <div class="shimmer h-40 rounded-xl"></div>
                        </div>
                        <div x-show="sheet.error" class="rounded-xl border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">
                            Couldn't load these details. Check your connection and try again.
                        </div>
                        <div x-show="!sheet.loading && !sheet.error" x-html="sheet.html"></div>
                    </div>
                </aside>
            </div>
        </template>
    </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $attributes = $__attributesOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__attributesOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal5863877a5171c196453bfa0bd807e410)): ?>
<?php $component = $__componentOriginal5863877a5171c196453bfa0bd807e410; ?>
<?php unset($__componentOriginal5863877a5171c196453bfa0bd807e410); ?>
<?php endif; ?>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/admin/analytics/index.blade.php ENDPATH**/ ?>