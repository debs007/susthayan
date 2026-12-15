
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['tabs', 'active', 'model' => 'tab', 'param' => 'tab']));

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

foreach (array_filter((['tabs', 'active', 'model' => 'tab', 'param' => 'tab']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $keys = array_keys($tabs);
    $activeIndex = max(array_search($active, $keys, true), 0);
    $count = count($keys);
?>

<div <?php echo e($attributes->class(['tabbar'])); ?> role="tablist">
    <span
        class="tabbar-indicator"
        style="width: calc((100% - 0.6rem) / <?php echo e($count); ?>); transform: translateX(<?php echo e($activeIndex * 100); ?>%);"
        :style="{ transform: 'translateX(' + (<?php echo \Illuminate\Support\Js::from($keys)->toHtml() ?>.indexOf(<?php echo e($model); ?>) * 100) + '%)' }"
        aria-hidden="true"
    ></span>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $tabs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $meta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <button
            type="button"
            role="tab"
            class="tabbar-tab"
            aria-selected="<?php echo e($key === $active ? 'true' : 'false'); ?>"
            :aria-selected="(<?php echo e($model); ?> === '<?php echo e($key); ?>').toString()"
            @click="<?php echo e($model); ?> = '<?php echo e($key); ?>'; const u = new URL(window.location.href); u.searchParams.set('<?php echo e($param); ?>', '<?php echo e($key); ?>'); history.replaceState(null, '', u)"
        >
            <span class="truncate"><?php echo e($meta['label']); ?></span>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($meta['count'] ?? 0) > 0): ?>
                <span class="count-badge <?php echo e(($meta['live'] ?? false) ? 'count-badge-live' : 'count-badge-muted'); ?>" title="<?php echo e($meta['countLabel'] ?? 'pending'); ?>"><?php echo e($meta['count'] > 99 ? '99+' : $meta['count']); ?></span>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </button>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</div>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/portal/tabs.blade.php ENDPATH**/ ?>