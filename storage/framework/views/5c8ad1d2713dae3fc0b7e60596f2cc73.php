<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => 'Dashboard']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Dashboard']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php
        $icon = [
            'bag' => 'M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2',
            'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4',
            'box' => 'M21 8 12 3 3 8l9 5 9-5ZM3 8v8l9 5 9-5V8m-9 5v8',
            'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4l3 2',
        ];
        $firstName = (string) Str::of(auth()->user()->name)->before(' ');
    ?>

    <?php if (isset($component)) { $__componentOriginal669931dbfcf84c8dcb10beae4ba4d943 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.page-header','data' => ['title' => 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.$firstName,'highlight' => $firstName,'subtitle' => auth()->user()->franchise?->name ? 'Today at '.auth()->user()->franchise->name.'.' : null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.$firstName),'highlight' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($firstName),'subtitle' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(auth()->user()->franchise?->name ? 'Today at '.auth()->user()->franchise->name.'.' : null)]); ?>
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

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Today\'s orders','value' => $todaysOrderCount,'icon' => $icon['bag'],'tone' => 'emerald','href' => route('franchise.orders.index')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Today\'s orders','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($todaysOrderCount),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['bag']),'tone' => 'emerald','href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('franchise.orders.index'))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($orderChangeVsYesterday !== 0): ?>
                <span class="font-medium <?php echo e($orderChangeVsYesterday > 0 ? 'text-success-600' : 'text-danger-600'); ?>"><?php echo e($orderChangeVsYesterday > 0 ? '↑' : '↓'); ?> <?php echo e(abs($orderChangeVsYesterday)); ?></span> vs. yesterday
            <?php else: ?>
                Same as yesterday
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(($navBadges['orders'] ?? 0) > 0): ?>
                · <span class="badge badge-amber badge-dot badge-live ml-0.5"><?php echo e($navBadges['orders']); ?> to prepare</span>
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Prescriptions to handle','value' => $pendingPrescriptions,'icon' => $icon['file'],'tone' => $pendingPrescriptions > 0 ? 'amber' : 'lime','href' => route('franchise.prescriptions.index'),'hint' => 'To review or turn into orders']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Prescriptions to handle','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($pendingPrescriptions),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['file']),'tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($pendingPrescriptions > 0 ? 'amber' : 'lime'),'href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('franchise.prescriptions.index')),'hint' => 'To review or turn into orders']); ?>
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
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()->franchise?->isSuper()): ?>
            <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Stock','value' => 'Always full','icon' => $icon['box'],'tone' => 'lime','href' => route('franchise.inventory.index'),'hint' => 'Super franchise - every product in stock']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Stock','value' => 'Always full','icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['box']),'tone' => 'lime','href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('franchise.inventory.index')),'hint' => 'Super franchise - every product in stock']); ?>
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
        <?php else: ?>
            <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Low stock','value' => $lowStockCount,'icon' => $icon['box'],'tone' => $lowStockCount > 0 ? 'amber' : 'mint','href' => route('franchise.inventory.index'),'hint' => 'Products running low']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Low stock','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lowStockCount),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['box']),'tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($lowStockCount > 0 ? 'amber' : 'mint'),'href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('franchise.inventory.index')),'hint' => 'Products running low']); ?>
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
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if (isset($component)) { $__componentOriginal1ffe72d90391b1d91ce283034d347f7e = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal1ffe72d90391b1d91ce283034d347f7e = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Near-expiry batches','value' => $watchBatches->count(),'icon' => $icon['clock'],'tone' => $watchBatches->isNotEmpty() ? 'amber' : 'forest','hint' => 'Within 90 days']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Near-expiry batches','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($watchBatches->count()),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['clock']),'tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($watchBatches->isNotEmpty() ? 'amber' : 'forest'),'hint' => 'Within 90 days']); ?>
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

    <?php if (isset($component)) { $__componentOriginale181eef94a6ddfdbcee04d1962974dc5 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginale181eef94a6ddfdbcee04d1962974dc5 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.revenue-panel','data' => ['class' => 'mt-6','six' => $revenueSix,'last' => $revenueLast,'custom' => $revenueCustom,'active' => $revenueTab,'action' => route('franchise.dashboard'),'scope' => 'your store']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.revenue-panel'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mt-6','six' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueSix),'last' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueLast),'custom' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueCustom),'active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueTab),'action' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('franchise.dashboard')),'scope' => 'your store']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginale181eef94a6ddfdbcee04d1962974dc5)): ?>
<?php $attributes = $__attributesOriginale181eef94a6ddfdbcee04d1962974dc5; ?>
<?php unset($__attributesOriginale181eef94a6ddfdbcee04d1962974dc5); ?>
<?php endif; ?>
<?php if (isset($__componentOriginale181eef94a6ddfdbcee04d1962974dc5)): ?>
<?php $component = $__componentOriginale181eef94a6ddfdbcee04d1962974dc5; ?>
<?php unset($__componentOriginale181eef94a6ddfdbcee04d1962974dc5); ?>
<?php endif; ?>

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3 rounded-xl border border-border bg-canvas-raised">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <h2 class="font-display font-semibold">Recent orders</h2>
                <a href="<?php echo e(route('franchise.orders.index')); ?>" class="text-xs font-semibold text-primary-600 hover:text-primary-700">View all →</a>
            </div>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                        <th class="px-5 py-3 font-medium">Order</th>
                        <th class="px-5 py-3 font-medium">Customer</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <tr>
                            <td class="px-5 py-3 font-code text-xs"><a href="<?php echo e(route('franchise.orders.show', $order)); ?>" class="font-medium text-primary-700 hover:underline">#HP-<?php echo e($order->id); ?></a></td>
                            <td class="px-5 py-3"><?php echo e($order->user?->name ?? $order->walk_in_customer_name ?? 'Walk-in'); ?></td>
                            <td class="px-5 py-3">
                                <?php if (isset($component)) { $__componentOriginal885ab9b9a41df76271a1479c8184a9e1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal885ab9b9a41df76271a1479c8184a9e1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.status-badge','data' => ['status' => $order->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($order->status)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal885ab9b9a41df76271a1479c8184a9e1)): ?>
<?php $attributes = $__attributesOriginal885ab9b9a41df76271a1479c8184a9e1; ?>
<?php unset($__attributesOriginal885ab9b9a41df76271a1479c8184a9e1); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal885ab9b9a41df76271a1479c8184a9e1)): ?>
<?php $component = $__componentOriginal885ab9b9a41df76271a1479c8184a9e1; ?>
<?php unset($__componentOriginal885ab9b9a41df76271a1479c8184a9e1); ?>
<?php endif; ?>
                            </td>
                            <td class="px-5 py-3 text-right font-code text-xs">₹<?php echo e(number_format($order->total_amount, 2)); ?></td>
                        </tr>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-ink-muted">No orders yet.</td>
                        </tr>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="lg:col-span-2 rounded-xl border border-border bg-canvas-raised">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <h2 class="font-display font-semibold">Batches to watch</h2>
                <a href="<?php echo e(route('franchise.inventory.index')); ?>" class="text-xs font-semibold text-primary-600 hover:text-primary-700">View all →</a>
            </div>
            <ul class="list-rise divide-y divide-border">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $watchBatches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $batch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <li class="freshness-<?php echo e($batch->freshness); ?> flex items-center justify-between border-l-4 px-5 py-3">
                        <div>
                            <p class="text-sm font-medium"><?php echo e($batch->product->name); ?></p>
                            <p class="font-code text-xs text-ink-muted"><?php echo e($batch->batch_no); ?></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="freshness-dot h-2 w-2 rounded-full"></span>
                            <span class="text-xs text-ink-muted"><?php echo e($batch->days_to_expiry); ?>d left</span>
                        </div>
                    </li>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <li class="px-5 py-8 text-center text-sm text-ink-muted">Nothing expiring soon.</li>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </ul>
        </div>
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
<?php /**PATH /var/www/susthayan/susthayan/resources/views/franchise/dashboard.blade.php ENDPATH**/ ?>