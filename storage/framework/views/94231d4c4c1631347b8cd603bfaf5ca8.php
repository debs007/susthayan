<?php if (isset($component)) { $__componentOriginal5863877a5171c196453bfa0bd807e410 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal5863877a5171c196453bfa0bd807e410 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.app','data' => ['title' => 'Orders']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.app'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Orders']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

    <?php
        $customerExportUrl = route('admin.orders.export', array_merge(request()->except(['page', 'po_page']), ['tab' => 'customer']));
        $franchiseExportUrl = route('admin.orders.export', array_merge(request()->except(['page', 'po_page']), ['tab' => 'franchise']));
        $customerFiltered = request()->hasAny(['search', 'status', 'order_type', 'franchise_id', 'unassigned', 'from', 'to']);
        $franchiseFiltered = request()->hasAny(['po_search', 'po_status', 'po_franchise_id', 'po_from', 'po_to']);
    ?>

    <div x-data="{ tab: '<?php echo e($tab); ?>' }">
        <?php if (isset($component)) { $__componentOriginal669931dbfcf84c8dcb10beae4ba4d943 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal669931dbfcf84c8dcb10beae4ba4d943 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.page-header','data' => ['title' => 'All orders','highlight' => 'orders','subtitle' => 'Customer orders from the app and storefront, and the purchase orders franchises raise with suppliers.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'All orders','highlight' => 'orders','subtitle' => 'Customer orders from the app and storefront, and the purchase orders franchises raise with suppliers.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

             <?php $__env->slot('actions', null, []); ?> 
                <a
                    :href="tab === 'franchise' ? <?php echo \Illuminate\Support\Js::from($franchiseExportUrl)->toHtml() ?> : <?php echo \Illuminate\Support\Js::from($customerExportUrl)->toHtml() ?>"
                    href="<?php echo e($tab === 'franchise' ? $franchiseExportUrl : $customerExportUrl); ?>"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600"
                >
                    <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Export CSV
                </a>
             <?php $__env->endSlot(); ?>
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

        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('success')): ?>
            <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600"><?php echo e(session('success')); ?></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

        <?php if (isset($component)) { $__componentOriginal799adf1d5fd6d69491c47dad766b0a7d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal799adf1d5fd6d69491c47dad766b0a7d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.tabs','data' => ['class' => 'mb-6 max-w-xl','active' => $tab,'tabs' => [
                'customer' => ['label' => 'Customer orders', 'count' => $pendingOrderCount, 'live' => true, 'countLabel' => 'confirmed, waiting to be prepared'],
                'franchise' => ['label' => 'Franchise orders', 'count' => $pendingPurchaseOrderCount, 'countLabel' => 'purchase orders pending approval'],
            ]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.tabs'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mb-6 max-w-xl','active' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tab),'tabs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
                'customer' => ['label' => 'Customer orders', 'count' => $pendingOrderCount, 'live' => true, 'countLabel' => 'confirmed, waiting to be prepared'],
                'franchise' => ['label' => 'Franchise orders', 'count' => $pendingPurchaseOrderCount, 'countLabel' => 'purchase orders pending approval'],
            ])]); ?>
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

        
        <section
            x-show="tab === 'customer'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            <?php if($tab !== 'customer'): ?> style="display: none" <?php endif; ?>
        >
            <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
                <input type="hidden" name="tab" value="customer">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = request()->only(['po_search', 'po_status', 'po_franchise_id', 'po_from', 'po_to']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
                    <input type="text" name="search" value="<?php echo e(request('search')); ?>" placeholder="Order #, customer, mobile" class="w-56 rounded-lg border border-border px-3 py-2 text-sm">
                </div>
                <?php if (isset($component)) { $__componentOriginal3120a395c696a63139d86f51747f76ab = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3120a395c696a63139d86f51747f76ab = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.date-range','data' => ['label' => 'Placed between']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.date-range'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['label' => 'Placed between']); ?>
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
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                    <select name="status" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = \App\Enums\OrderStatus::cases(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <option value="<?php echo e($status->value); ?>" <?php if(request('status') === $status->value): echo 'selected'; endif; ?>><?php echo e(ucfirst(str_replace('_', ' ', $status->value))); ?></option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Type</label>
                    <select name="order_type" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['product', 'lab_test', 'appointment', 'wallet_topup']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <option value="<?php echo e($type); ?>" <?php if(request('order_type') === $type): echo 'selected'; endif; ?>><?php echo e(ucfirst(str_replace('_', ' ', $type))); ?></option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Franchise</label>
                    <select name="franchise_id" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $franchises; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $franchise): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <option value="<?php echo e($franchise->id); ?>" <?php if((string) request('franchise_id') === (string) $franchise->id): echo 'selected'; endif; ?>><?php echo e($franchise->name); ?></option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </select>
                </div>
                <label class="mb-2 flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                    <input type="checkbox" name="unassigned" value="1" <?php if(request()->boolean('unassigned')): echo 'checked'; endif; ?>>
                    Awaiting assignment only
                </label>
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($customerFiltered): ?>
                    <a href="<?php echo e(route('admin.orders.index', ['tab' => 'customer'])); ?>" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </form>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between px-5 py-3.5">
                    <p class="text-sm text-ink-muted"><span class="font-display font-semibold text-ink"><?php echo e(number_format($orders->total())); ?></span> <?php echo e(Str::plural('order', $orders->total())); ?></p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                                <th class="px-5 py-3 font-medium">Order</th>
                                <th class="px-5 py-3 font-medium">Customer</th>
                                <th class="px-5 py-3 font-medium">Franchise</th>
                                <th class="px-5 py-3 font-medium">Type</th>
                                <th class="px-5 py-3 text-right font-medium">Amount</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Placed</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $order): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <?php $needsAssignment = ! $order->franchise && $order->order_type === 'product' && $order->status->value === 'confirmed'; ?>
                                <tr class="<?php echo e($needsAssignment ? 'hl-edge' : ''); ?>">
                                    <td class="px-5 py-3 font-code font-medium">#<?php echo e($order->id); ?></td>
                                    <td class="px-5 py-3">
                                        <p class="font-medium"><?php echo e($order->user?->name ?? $order->walk_in_customer_name ?? 'Unknown customer'); ?></p>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->user?->mobile): ?>
                                            <p class="text-xs text-ink-muted">+91 <?php echo e($order->user->mobile); ?></p>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3 text-ink-muted">
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($order->franchise): ?>
                                            <?php echo e($order->franchise->name); ?>

                                        <?php elseif($order->order_type === 'product'): ?>
                                            <span class="badge badge-amber">Awaiting assignment</span>
                                        <?php else: ?>
                                            &mdash;
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </td>
                                    <td class="px-5 py-3"><span class="badge badge-sage"><?php echo e(str_replace('_', ' ', $order->order_type)); ?></span></td>
                                    <td class="px-5 py-3 text-right font-code">₹<?php echo e(number_format($order->total_amount, 2)); ?></td>
                                    <td class="px-5 py-3"><?php if (isset($component)) { $__componentOriginal885ab9b9a41df76271a1479c8184a9e1 = $component; } ?>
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
<?php endif; ?></td>
                                    <td class="px-5 py-3 text-xs text-ink-muted"><?php echo e($order->created_at->format('d M Y, h:i A')); ?></td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="<?php echo e(route('admin.orders.show', $order)); ?>" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Details →</a>
                                    </td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-ink-muted">No orders match these filters.</td>
                                </tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4"><?php echo e($orders->links()); ?></div>
        </section>

        
        <section
            x-show="tab === 'franchise'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            <?php if($tab !== 'franchise'): ?> style="display: none" <?php endif; ?>
        >
            <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
                <input type="hidden" name="tab" value="franchise">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = request()->only(['search', 'status', 'order_type', 'franchise_id', 'unassigned', 'from', 'to']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <input type="hidden" name="<?php echo e($key); ?>" value="<?php echo e($value); ?>">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
                    <input type="text" name="po_search" value="<?php echo e(request('po_search')); ?>" placeholder="PO # or supplier" class="w-56 rounded-lg border border-border px-3 py-2 text-sm">
                </div>
                <?php if (isset($component)) { $__componentOriginal3120a395c696a63139d86f51747f76ab = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3120a395c696a63139d86f51747f76ab = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.date-range','data' => ['prefix' => 'po_','label' => 'Raised between']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.date-range'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['prefix' => 'po_','label' => 'Raised between']); ?>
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
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                    <select name="po_status" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = \App\Enums\PurchaseOrderStatus::cases(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <option value="<?php echo e($status->value); ?>" <?php if(request('po_status') === $status->value): echo 'selected'; endif; ?>><?php echo e(ucfirst(str_replace('_', ' ', $status->value))); ?></option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Franchise</label>
                    <select name="po_franchise_id" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $franchises; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $franchise): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                            <option value="<?php echo e($franchise->id); ?>" <?php if((string) request('po_franchise_id') === (string) $franchise->id): echo 'selected'; endif; ?>><?php echo e($franchise->name); ?></option>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($franchiseFiltered): ?>
                    <a href="<?php echo e(route('admin.orders.index', ['tab' => 'franchise'])); ?>" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </form>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between px-5 py-3.5">
                    <p class="text-sm text-ink-muted"><span class="font-display font-semibold text-ink"><?php echo e(number_format($purchaseOrders->total())); ?></span> purchase <?php echo e(Str::plural('order', $purchaseOrders->total())); ?></p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                                <th class="px-5 py-3 font-medium">PO</th>
                                <th class="px-5 py-3 font-medium">Franchise</th>
                                <th class="px-5 py-3 font-medium">Supplier</th>
                                <th class="px-5 py-3 text-right font-medium">Items</th>
                                <th class="px-5 py-3 text-right font-medium">Amount</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Raised</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $purchaseOrders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $po): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <tr class="<?php echo e($po->status->value === 'pending_approval' ? 'hl-edge' : ''); ?>">
                                    <td class="px-5 py-3 font-code font-medium">PO-<?php echo e($po->id); ?></td>
                                    <td class="px-5 py-3 font-medium"><?php echo e($po->franchise?->name ?? '—'); ?></td>
                                    <td class="px-5 py-3 text-ink-muted"><?php echo e($po->supplier?->name ?? '—'); ?></td>
                                    <td class="px-5 py-3 text-right font-code text-xs"><?php echo e($po->items_count); ?></td>
                                    <td class="px-5 py-3 text-right font-code">₹<?php echo e(number_format($po->total_amount, 2)); ?></td>
                                    <td class="px-5 py-3"><?php if (isset($component)) { $__componentOriginal885ab9b9a41df76271a1479c8184a9e1 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal885ab9b9a41df76271a1479c8184a9e1 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.portal.status-badge','data' => ['status' => $po->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('portal.status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($po->status)]); ?>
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
<?php endif; ?></td>
                                    <td class="px-5 py-3 text-xs text-ink-muted"><?php echo e($po->created_at->format('d M Y, h:i A')); ?></td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="<?php echo e(route('admin.purchase-orders.show', $po)); ?>" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Details →</a>
                                    </td>
                                </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-ink-muted">No purchase orders match these filters.</td>
                                </tr>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4"><?php echo e($purchaseOrders->links()); ?></div>
        </section>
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
<?php /**PATH /var/www/susthayan/susthayan/resources/views/admin/orders/index.blade.php ENDPATH**/ ?>