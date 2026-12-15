<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'emerald', 'href' => null]));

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

foreach (array_filter((['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'emerald', 'href' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $tones = [
        'emerald' => ['from-primary-400 to-primary-600', 'bg-primary-400/25'],
        'mint' => ['from-mint-400 to-mint-600', 'bg-mint-400/25'],
        'lime' => ['from-lime-300 to-lime-600', 'bg-lime-300/35'],
        'forest' => ['from-primary-600 to-forest-900', 'bg-primary-600/20'],
        'amber' => ['from-honey-100 to-honey-500', 'bg-honey-500/20'],
    ];
    [$chip, $glow] = $tones[$tone] ?? $tones['emerald'];
    $tag = $href ? 'a' : 'div';
?>

<<?php echo e($tag); ?> <?php if($href): ?> href="<?php echo e($href); ?>" <?php endif; ?> <?php echo e($attributes->class(['card-lift relative block overflow-hidden rounded-xl border border-border bg-canvas-raised p-5'])); ?>>
    <span class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full blur-2xl <?php echo e($glow); ?>" aria-hidden="true"></span>
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-muted"><?php echo e($label); ?></p>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($icon): ?>
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-br <?php echo e($chip); ?> text-white shadow-md shadow-primary-900/15">
                <svg viewBox="0 0 24 24" fill="none" class="h-[18px] w-[18px]" aria-hidden="true"><path d="<?php echo e($icon); ?>" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <p class="relative mt-2 font-display text-3xl font-semibold tracking-tight"><?php echo e($value); ?></p>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hint || $slot->isNotEmpty()): ?>
        <div class="relative mt-1.5 text-xs text-ink-muted"><?php echo e($hint); ?><?php echo e($slot); ?></div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</<?php echo e($tag); ?>>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/portal/stat.blade.php ENDPATH**/ ?>