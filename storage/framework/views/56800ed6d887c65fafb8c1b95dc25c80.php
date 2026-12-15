
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['six', 'last', 'custom' => null, 'active' => 'six', 'action', 'scope' => null]));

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

foreach (array_filter((['six', 'last', 'custom' => null, 'active' => 'six', 'action', 'scope' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $panels = [
        'six' => ['series' => $six, 'caption' => 'Monthly, '.$six['from']->format('M Y').' – '.$six['to']->format('M Y')],
        'last' => ['series' => $last, 'caption' => 'Daily, '.$last['from']->format('F Y')],
        'custom' => ['series' => $custom, 'caption' => $custom ? ($custom['granularity'] === 'day' ? 'Daily' : 'Monthly').', '.$custom['from']->format('d M Y').' – '.$custom['to']->format('d M Y') : null],
    ];
    $inr = fn (float $v) => '₹'.number_format($v, 0);
?>

<section x-data="{ rev: '<?php echo e($active); ?>' }" <?php echo e($attributes->class(['rounded-xl border border-border bg-canvas-raised p-5 sm:p-6'])); ?>>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="font-display text-lg font-semibold"><span class="hl">Revenue</span></h2>
            <p class="mt-0.5 text-xs text-ink-muted">Delivered and picked-up orders, by delivery date<?php echo e($scope ? ' · '.$scope : ''); ?>.</p>
        </div>
        <?php if (isset($component)) { $__componentOriginal799adf1d5fd6d69491c47dad766b0a7d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal799adf1d5fd6d69491c47dad766b0a7d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.tabs','data' => ['class' => 'w-full max-w-sm','model' => 'rev','param' => 'revenue','active' => $active,'tabs' => ['six' => ['label' => '6 months'], 'last' => ['label' => 'Last month'], 'custom' => ['label' => 'Custom']]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.tabs'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-full max-w-sm','model' => 'rev','param' => 'revenue','active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($active),'tabs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['six' => ['label' => '6 months'], 'last' => ['label' => 'Last month'], 'custom' => ['label' => 'Custom']])]); ?>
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
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $panels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $panel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <div
            x-show="rev === '<?php echo e($key); ?>'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            <?php if($active !== $key): ?> style="display: none" <?php endif; ?>
            class="mt-5"
        >
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($key === 'custom'): ?>
                <form method="GET" action="<?php echo e($action); ?>" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-white/80 bg-white/50 p-3">
                    <input type="hidden" name="revenue" value="custom">
                    <?php if (isset($component)) { $__componentOriginal3120a395c696a63139d86f51747f76ab = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3120a395c696a63139d86f51747f76ab = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.date-range','data' => ['prefix' => 'rev_','label' => 'Revenue between','from' => $custom ? $custom['from']->toDateString() : null,'to' => $custom ? $custom['to']->toDateString() : null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.date-range'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix' => 'rev_','label' => 'Revenue between','from' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($custom ? $custom['from']->toDateString() : null),'to' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($custom ? $custom['to']->toDateString() : null)]); ?>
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
                    <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Show revenue</button>
                    <p class="mb-2 text-xs text-ink-muted">Up to <?php echo e(\App\Services\Reporting\RevenueSeries::MAX_DAILY_DAYS); ?> days shows each day; longer ranges show each month.</p>
                </form>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($series = $panel['series']): ?>
                <?php
                    $change = $series['changePercent'];
                ?>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="rounded-xl bg-gradient-to-br from-primary-500 to-primary-700 p-4 text-white shadow-lg shadow-primary-900/20">
                        <p class="text-xs font-medium text-white/75">Total revenue</p>
                        <p class="mt-1 font-display text-2xl font-semibold tracking-tight"><?php echo e($inr($series['total'])); ?></p>
                        <p class="mt-0.5 text-[11px] text-white/70"><?php echo e($panel['caption']); ?></p>
                    </div>
                    <div class="rounded-xl border border-white/80 bg-white/55 p-4">
                        <p class="text-xs font-medium text-ink-muted">Orders delivered</p>
                        <p class="mt-1 font-display text-2xl font-semibold tracking-tight"><?php echo e(number_format($series['orders'])); ?></p>
                    </div>
                    <div class="rounded-xl border border-white/80 bg-white/55 p-4">
                        <p class="text-xs font-medium text-ink-muted">Average order</p>
                        <p class="mt-1 font-display text-2xl font-semibold tracking-tight"><?php echo e($inr($series['average'])); ?></p>
                    </div>
                    <div class="rounded-xl border border-white/80 bg-white/55 p-4">
                        <p class="text-xs font-medium text-ink-muted">vs previous period</p>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($change === null): ?>
                            <p class="mt-1 font-display text-2xl font-semibold tracking-tight text-ink-muted">—</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">No revenue before this period</p>
                        <?php else: ?>
                            <p class="mt-1 flex items-center gap-1.5 font-display text-2xl font-semibold tracking-tight <?php echo e($change >= 0 ? 'text-success-600' : 'text-danger-600'); ?>">
                                <span aria-hidden="true"><?php echo e($change >= 0 ? '↑' : '↓'); ?></span><?php echo e(abs($change)); ?>%
                                <span class="sr-only"><?php echo e($change >= 0 ? 'up' : 'down'); ?></span>
                            </p>
                            <p class="mt-0.5 text-[11px] text-ink-muted"><?php echo e($inr($series['previousTotal'])); ?> the period before</p>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <div class="mt-6">
                    <?php if (isset($component)) { $__componentOriginalce2297b054c1b1f944223ff412f7d915 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce2297b054c1b1f944223ff412f7d915 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.revenue-chart','data' => ['series' => $series]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.revenue-chart'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['series' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($series)]); ?>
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
            <?php else: ?>
                <div class="rounded-xl border border-dashed border-primary-200 bg-white/40 px-6 py-12 text-center">
                    <p class="font-display font-semibold">Pick any calendar range</p>
                    <p class="mt-1 text-sm text-ink-muted">Choose dates above or a quick range to see revenue for exactly that period.</p>
                </div>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</section>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/portal/revenue-panel.blade.php ENDPATH**/ ?>