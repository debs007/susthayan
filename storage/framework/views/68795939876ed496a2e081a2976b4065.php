
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['rows', 'label', 'empty' => 'Nothing to show for these filters.', 'ranked' => true]));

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

foreach (array_filter((['rows', 'label', 'empty' => 'Nothing to show for these filters.', 'ranked' => true]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $rows = collect($rows)->values();
    $max = (float) ($rows->max('value') ?: 0);
?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($rows->isEmpty() || $max <= 0): ?>
    <p <?php echo e($attributes->class(['rounded-lg border border-dashed border-border px-4 py-8 text-center text-sm text-ink-muted'])); ?>><?php echo e($empty); ?></p>
<?php else: ?>
    <ul <?php echo e($attributes->class(['list-rise space-y-0.5'])); ?> aria-label="<?php echo e($label); ?>">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php
                $width = $row['value'] > 0 ? max($row['value'] / $max * 100, 1.5) : 0;
                $sheet = $row['sheet'] ?? null;
                $tips = array_filter((array) ($row['tip'] ?? []));
            ?>
            <li class="group relative">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($sheet): ?>
                    <button
                        type="button"
                        @click="openSheet(<?php echo \Illuminate\Support\Js::from($sheet['type'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from((string) $sheet['key'])->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($sheet['title'] ?? $row['label'])->toHtml() ?>)"
                        class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1.5 rounded-lg px-2.5 py-2 text-left outline-none transition hover:bg-primary-900/[0.04] focus-visible:bg-primary-50/80"
                        aria-label="<?php echo e($row['label']); ?>: <?php echo e($row['display']); ?><?php echo e($tips ? ', '.implode(', ', $tips) : ''); ?>. Open details."
                    >
                <?php else: ?>
                    <div
                        tabindex="0"
                        class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1.5 rounded-lg px-2.5 py-2 outline-none transition hover:bg-primary-900/[0.04] focus-visible:bg-primary-50/80"
                        aria-label="<?php echo e($row['label']); ?>: <?php echo e($row['display']); ?><?php echo e($tips ? ', '.implode(', ', $tips) : ''); ?>"
                    >
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <span class="flex min-w-0 items-baseline gap-2 text-sm text-ink">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($ranked): ?>
                            <span class="w-5 flex-shrink-0 text-right font-code text-[11px] text-ink-muted"><?php echo e($i + 1); ?></span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <span class="truncate font-medium"><?php echo e($row['label']); ?></span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($row['sub'])): ?>
                            <span class="hidden truncate text-xs text-ink-muted sm:inline"><?php echo e($row['sub']); ?></span>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </span>
                    <span class="flex items-center gap-1.5 font-code text-xs font-semibold text-ink">
                        <?php echo e($row['display']); ?>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($sheet): ?>
                            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 text-ink-muted transition group-hover:translate-x-0.5 group-hover:text-primary-600" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </span>
                    <span class="col-span-2 block h-2.5 overflow-hidden rounded-r-[4px] bg-primary-900/[0.05] <?php echo e($ranked ? 'ml-7' : ''); ?>" aria-hidden="true">
                        <span class="bar-grow-x block h-full rounded-r-[4px] bg-primary-500 transition group-hover:brightness-110" style="width: <?php echo e($width); ?>%; animation-delay: <?php echo e(min($i * 30, 300)); ?>ms;"></span>
                    </span>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($sheet): ?>
                    </button>
                <?php else: ?>
                    </div>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($tips): ?>
                    <span class="pointer-events-none absolute right-2 top-full z-20 -mt-1 hidden whitespace-nowrap rounded-lg border border-white/80 bg-white/95 px-3 py-2 text-left shadow-lg shadow-primary-900/15 backdrop-blur group-hover:block group-focus-within:block">
                        <span class="flex items-center gap-2">
                            <span class="h-0.5 w-3 rounded-full bg-primary-500" aria-hidden="true"></span>
                            <span class="font-display text-sm font-semibold text-ink"><?php echo e($row['display']); ?></span>
                        </span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $tips; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tip): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <span class="mt-0.5 block text-[11px] text-ink-muted"><?php echo e($tip); ?></span>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </span>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </li>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </ul>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/portal/bar-list.blade.php ENDPATH**/ ?>