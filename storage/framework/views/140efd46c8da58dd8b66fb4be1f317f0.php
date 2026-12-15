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
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;

    // One colour per stage, all from the green family except the two
    // "needs attention" (amber) and "failed/stopped" (red) states.
    [$tone, $live] = match ($value) {
        'confirmed', 'pending_approval', 'pending', 'open' => ['badge-amber', true],
        'preparing', 'approved', 'processing', 'scheduled' => ['badge-mint', false],
        'ready_for_dispatch', 'out_for_delivery', 'in_transit', 'generated' => ['badge-lime', true],
        'delivered', 'picked_up', 'completed', 'paid', 'verified', 'resolved', 'released', 'success' => ['badge-emerald', false],
        'cancelled', 'refunded', 'rejected', 'failed' => ['badge-red', false],
        default => ['badge-sage', false],
    };
?>

<span <?php echo e($attributes->class(['badge badge-dot', $tone, 'badge-live' => $live])); ?>><?php echo e(str_replace('_', ' ', $value)); ?></span>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/portal/status-badge.blade.php ENDPATH**/ ?>