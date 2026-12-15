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
            'rupee' => 'M7 5h10M7 9h10M9.5 5c3.5 0 5 1.8 5 4s-1.5 4-5 4H7l7 6',
            'bag' => 'M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2',
            'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4',
            'truck' => 'M3 6h11v10H3V6Zm11 3h4l3 3v4h-7M7.5 19.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z',
        ];
    ?>

    <?php if (isset($component)) { $__componentOriginal669931dbfcf84c8dcb10beae4ba4d943 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.page-header','data' => ['title' => 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.Str::of(auth()->user()->name)->before(' '),'highlight' => (string) Str::of(auth()->user()->name)->before(' '),'subtitle' => 'Here\'s how the network is doing today.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.Str::of(auth()->user()->name)->before(' ')),'highlight' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute((string) Str::of(auth()->user()->name)->before(' ')),'subtitle' => 'Here\'s how the network is doing today.']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Today\'s revenue','value' => '₹'.number_format($todaysRevenue, 0),'icon' => $icon['rupee'],'tone' => 'emerald']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Today\'s revenue','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute('₹'.number_format($todaysRevenue, 0)),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['rupee']),'tone' => 'emerald']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($revenueChangePercent !== null): ?>
                <span class="font-medium <?php echo e($revenueChangePercent >= 0 ? 'text-success-600' : 'text-danger-600'); ?>"><?php echo e($revenueChangePercent >= 0 ? '↑' : '↓'); ?> <?php echo e(abs($revenueChangePercent)); ?>%</span> vs. yesterday
            <?php else: ?>
                Delivered today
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Orders today','value' => $todaysOrderCount,'icon' => $icon['bag'],'tone' => 'mint','href' => route('admin.orders.index')]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Orders today','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($todaysOrderCount),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['bag']),'tone' => 'mint','href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('admin.orders.index'))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            across <?php echo e($activeFranchiseCount); ?> active <?php echo e(Str::plural('franchise', $activeFranchiseCount)); ?>

            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($unassignedCount > 0): ?>
                · <span class="badge badge-amber badge-dot badge-live ml-0.5"><?php echo e($unassignedCount); ?> unassigned</span>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Pending prescriptions','value' => $pendingPrescriptions,'icon' => $icon['file'],'tone' => $pendingPrescriptions > 0 ? 'amber' : 'lime','href' => route('admin.prescriptions.index', ['status' => 'pending'])]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Pending prescriptions','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($pendingPrescriptions),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['file']),'tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($pendingPrescriptions > 0 ? 'amber' : 'lime'),'href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('admin.prescriptions.index', ['status' => 'pending']))]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

            <?php echo e($pendingPrescriptions > 0 ? 'Needs review' : 'All caught up'); ?>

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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.stat','data' => ['label' => 'Delivery success rate','value' => $deliverySuccessRate !== null ? $deliverySuccessRate.'%' : '—','icon' => $icon['truck'],'tone' => 'forest','hint' => 'last 7 days']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.stat'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Delivery success rate','value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($deliverySuccessRate !== null ? $deliverySuccessRate.'%' : '—'),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon['truck']),'tone' => 'forest','hint' => 'last 7 days']); ?>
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
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.revenue-panel','data' => ['class' => 'mt-6','six' => $revenueSix,'last' => $revenueLast,'custom' => $revenueCustom,'active' => $revenueTab,'action' => route('admin.dashboard'),'scope' => 'all franchises']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.revenue-panel'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mt-6','six' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueSix),'last' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueLast),'custom' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueCustom),'active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($revenueTab),'action' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(route('admin.dashboard')),'scope' => 'all franchises']); ?>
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

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 class="font-display font-semibold">Recent orders</h2>
                    <a href="<?php echo e(route('admin.orders.index')); ?>" class="text-xs font-semibold text-primary-600 hover:text-primary-700">View all →</a>
                </div>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                            <th class="px-5 py-3 font-medium">Order</th>
                            <th class="px-5 py-3 font-medium">Customer</th>
                            <th class="px-5 py-3 font-medium">Franchise</th>
                            <th class="px-5 py-3 text-right font-medium">Amount</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $recentOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <tr>
                                <td class="px-5 py-3 font-code text-xs font-medium"><a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="text-primary-700 hover:underline">#HP-<?php echo e($order->id); ?></a></td>
                                <td class="px-5 py-3"><?php echo e($order->user?->name ?? $order->walk_in_customer_name ?? 'Walk-in'); ?></td>
                                <td class="px-5 py-3 text-ink-muted"><?php echo e($order->franchise?->name ?? '—'); ?></td>
                                <td class="px-5 py-3 text-right font-code text-xs">₹<?php echo e(number_format($order->total_amount, 2)); ?></td>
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
                            </tr>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-ink-muted">No orders yet.</td>
                            </tr>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-4 font-display font-semibold">Hourly orders today</h2>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($hourlyOrders->sum() > 0): ?>
                    <?php $peak = max($hourlyOrders->max(), 1); ?>
                    <div class="flex h-32 items-end gap-1">
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $hourlyOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $hour => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <div class="group relative flex h-full flex-1 items-end">
                                <div
                                    class="mx-auto w-full max-w-[24px] rounded-t-[4px] transition group-hover:brightness-110 <?php echo e($count > 0 ? 'bg-primary-500' : 'bg-primary-900/10'); ?>"
                                    style="height: <?php echo e($count > 0 ? max(($count / $peak) * 100, 6) : 2); ?>%"
                                ></div>
                                <div class="pointer-events-none absolute -top-7 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md border border-white/80 bg-white/95 px-2 py-1 text-[10px] text-ink-muted opacity-0 shadow transition-opacity group-hover:opacity-100">
                                    <span class="font-semibold text-ink"><?php echo e($count); ?></span> · <?php echo e(\Carbon\Carbon::createFromTime($hour)->format('ga')); ?>

                                </div>
                            </div>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </div>
                    <div class="mt-2 flex justify-between text-[10px] text-ink-muted">
                        <span>12am</span><span>6am</span><span>12pm</span><span>6pm</span><span>now</span>
                    </div>
                <?php else: ?>
                    <p class="py-8 text-center text-sm text-ink-muted">No orders yet today.</p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
        </div>

        <div class="rounded-xl border border-border bg-canvas-raised">
            <div class="border-b border-border px-5 py-4">
                <h2 class="font-display font-semibold">Recent activity</h2>
            </div>
            <div class="list-rise divide-y divide-border">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $recentActivity; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <div class="flex gap-3 px-5 py-3 text-sm">
                        <span class="mt-1.5 h-2 w-2 flex-shrink-0 rounded-full bg-gradient-to-br from-lime-300 to-primary-500 ring-4 ring-primary-50" aria-hidden="true"></span>
                        <div>
                            <p><?php echo e($item['message']); ?></p>
                            <p class="mt-0.5 text-xs text-ink-muted"><?php echo e($item['timestamp']->diffForHumans()); ?></p>
                        </div>
                    </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <p class="px-5 py-8 text-center text-sm text-ink-muted">Nothing to show yet.</p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </div>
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
<?php /**PATH /var/www/susthayan/susthayan/resources/views/admin/dashboard.blade.php ENDPATH**/ ?>