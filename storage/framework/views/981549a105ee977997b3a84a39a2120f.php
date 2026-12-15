
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['value', 'suffix' => 'vs previous period']));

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

foreach (array_filter((['value', 'suffix' => 'vs previous period']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($value === null): ?>
    <span <?php echo e($attributes->class(['text-ink-muted'])); ?>>No sales in the previous period</span>
<?php elseif(abs($value) < 0.05): ?>
    <span <?php echo e($attributes->class(['text-ink-muted'])); ?>>No change <?php echo e($suffix); ?></span>
<?php else: ?>
    <?php $up = $value >= 0; ?>
    <span <?php echo e($attributes->class(['inline-flex items-center gap-1'])); ?>>
        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 <?php echo e($up ? 'text-success-600' : 'text-danger-600'); ?>" aria-hidden="true">
            <path d="<?php echo e($up ? 'M12 19V5m-6 6 6-6 6 6' : 'M12 5v14m6-6-6 6-6-6'); ?>" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="font-semibold text-ink"><?php echo e($up ? 'Up' : 'Down'); ?> <?php echo e(rtrim(rtrim(number_format(abs($value), 1), '0'), '.')); ?>%</span>
        <span class="text-ink-muted"><?php echo e($suffix); ?></span>
    </span>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/portal/delta.blade.php ENDPATH**/ ?>