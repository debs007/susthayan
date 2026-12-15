<?php
    $user = auth('web')->user();
    $isAdminPortal = $user->hasAnyRole(['Super Admin', 'Accountant']);

    $franchiseNav = [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'franchise.dashboard', 'live' => true, 'icon' => 'grid'],
        ],
        'Operations' => [
            ['label' => 'Orders', 'route' => 'franchise.orders.index', 'active' => 'franchise.orders.*', 'live' => true, 'icon' => 'cart', 'badge' => 'orders'],
            ['label' => 'POS / Walk-in', 'route' => 'franchise.pos.index', 'live' => true, 'icon' => 'receipt'],
            ['label' => 'Prescriptions', 'route' => 'franchise.prescriptions.index', 'active' => 'franchise.prescriptions.*', 'live' => true, 'icon' => 'file', 'badge' => 'prescriptions'],
        ],
        'Inventory' => [
            ['label' => 'Stock', 'route' => 'franchise.inventory.index', 'active' => 'franchise.inventory.*', 'live' => true, 'icon' => 'box'],
            ['label' => 'Purchase Orders', 'route' => 'franchise.purchase-orders.index', 'active' => 'franchise.purchase-orders.*', 'live' => true, 'icon' => 'truck', 'badge' => 'purchase_orders'],
        ],
        'Finance' => [
            ['label' => 'Settlements', 'route' => 'franchise.settlements.index', 'live' => true, 'icon' => 'wallet'],
        ],
    ];

    $adminNav = [
        'Overview' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'live' => true, 'icon' => 'grid'],
            ['label' => 'Analytics', 'route' => 'admin.analytics.index', 'active' => 'admin.analytics.*', 'live' => true, 'icon' => 'trend'],
        ],
        'Operations' => [
            ['label' => 'Orders', 'route' => 'admin.orders.index', 'active' => 'admin.orders.*', 'live' => true, 'icon' => 'cart', 'badge' => 'orders'],
            ['label' => 'POS / Walk-in', 'route' => 'admin.pos.index', 'live' => true, 'icon' => 'receipt'],
            ['label' => 'Prescriptions', 'route' => 'admin.prescriptions.index', 'active' => 'admin.prescriptions.*', 'live' => true, 'icon' => 'file', 'badge' => 'prescriptions'],
            ['label' => 'Dr Bookings', 'route' => 'admin.appointment-bookings.index', 'active' => 'admin.appointment-bookings.*', 'live' => true, 'icon' => 'calendar'],
        ],
        'Head office' => [
            ['label' => 'Head office stock', 'route' => 'admin.head-office.stock', 'active' => 'admin.head-office.stock', 'live' => true, 'icon' => 'box'],
            ['label' => 'Head office POs', 'route' => 'admin.head-office.purchase-orders.index', 'active' => 'admin.head-office.purchase-orders.*', 'live' => true, 'icon' => 'truck', 'badge' => 'head_office_pos'],
        ],
        'Admin' => [
            ['label' => 'Franchises', 'route' => 'admin.franchises.index', 'active' => 'admin.franchises.*', 'live' => true, 'icon' => 'store'],
            ['label' => 'Catalogue', 'route' => 'admin.products.index', 'active' => 'admin.products.*|admin.categories.*', 'live' => true, 'icon' => 'box'],
            ['label' => 'Brands', 'route' => 'admin.brands.index', 'active' => 'admin.brands.*', 'live' => true, 'icon' => 'tag'],
            ['label' => 'Lab Tests', 'route' => 'admin.lab-tests.index', 'active' => 'admin.lab-tests.*|admin.lab-test-categories.*|admin.lab-test-blocked-dates.*', 'live' => true, 'icon' => 'flask'],
            ['label' => 'Lab Centers', 'route' => 'admin.lab-centers.index', 'active' => 'admin.lab-centers.*', 'live' => true, 'icon' => 'building'],
            ['label' => 'Home Banners', 'route' => 'admin.home-banners.index', 'active' => 'admin.home-banners.*', 'live' => true, 'icon' => 'image'],
            ['label' => 'Coupons', 'route' => 'admin.coupons.index', 'active' => 'admin.coupons.*', 'live' => true, 'icon' => 'ticket'],
            ['label' => 'Health Articles', 'route' => 'admin.health-articles.index', 'active' => 'admin.health-articles.*', 'live' => true, 'icon' => 'book'],
            ['label' => 'Departments', 'route' => 'admin.departments.index', 'active' => 'admin.departments.*', 'live' => true, 'icon' => 'layers'],
            ['label' => 'Hospitals', 'route' => 'admin.hospitals.index', 'active' => 'admin.hospitals.*', 'live' => true, 'icon' => 'hospital'],
            ['label' => 'Doctors', 'route' => 'admin.doctors.index', 'active' => 'admin.doctors.*', 'live' => true, 'icon' => 'stethoscope'],
            ['label' => 'Suppliers & PO', 'route' => 'admin.vendors.index', 'active' => 'admin.vendors.*|admin.purchase-orders.*', 'live' => true, 'icon' => 'truck'],
        ],
        'Finance' => [
            ['label' => 'Settlements', 'route' => 'admin.settlements.index', 'live' => true, 'icon' => 'wallet'],
            ['label' => 'Reports', 'route' => 'admin.reports.sales-register', 'active' => 'admin.reports.*', 'live' => true, 'icon' => 'chart'],
        ],
        'System' => [
            ['label' => 'Customers', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*', 'live' => true, 'icon' => 'users'],
            ['label' => 'Help & Support', 'route' => 'admin.support-queries.index', 'active' => 'admin.support-queries.*', 'live' => true, 'icon' => 'chat', 'badge' => 'support'],
            ['label' => 'Send Notification', 'route' => 'admin.notifications.create', 'active' => 'admin.notifications.*', 'live' => true, 'icon' => 'bell'],
            ['label' => 'Users & Roles', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'live' => true, 'icon' => 'shield'],
            ['label' => 'Audit Log', 'route' => 'admin.audit-log.index', 'live' => true, 'icon' => 'clock'],
        ],
    ];

    // A super franchise never restocks, so it has no purchase orders.
    if (! $isAdminPortal && $user->franchise?->isSuper()) {
        $franchiseNav['Inventory'] = array_values(array_filter(
            $franchiseNav['Inventory'],
            fn ($item) => $item['route'] !== 'franchise.purchase-orders.index'
        ));
    }

    // The head office counter sells - that's for a Super Admin, not an Accountant.
    if ($isAdminPortal && ! $user->hasRole('Super Admin')) {
        $adminNav['Operations'] = array_values(array_filter(
            $adminNav['Operations'],
            fn ($item) => $item['route'] !== 'admin.pos.index'
        ));
    }

    $navSections = $isAdminPortal ? $adminNav : $franchiseNav;

    // 24x24 stroke icons (one path string each) for the sidebar.
    $icons = [
        'grid' => 'M4 5a1 1 0 0 1 1-1h5v7H4V5Zm10-1h5a1 1 0 0 1 1 1v4h-6V4ZM4 15h6v5H5a1 1 0 0 1-1-1v-4Zm10-2h6v6a1 1 0 0 1-1 1h-5v-7Z',
        'cart' => 'M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.76L21 8H6m3 12.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm9 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
        'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6m-6 4h3',
        'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4',
        'box' => 'M21 8 12 3 3 8l9 5 9-5ZM3 8v8l9 5 9-5V8m-9 5v8',
        'truck' => 'M3 6h11v10H3V6Zm11 3h4l3 3v4h-7M7.5 19.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z',
        'wallet' => 'M4 7a2 2 0 0 1 2-2h12v4M4 7v10a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2Zm12 7h.01',
        'store' => 'M3 9l1.5-5h15L21 9M3 9h18M3 9v10a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V9M9 20v-6h6v6',
        'tag' => 'M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9Zm4.5-4.5h.01',
        'flask' => 'M9 3h6m-5 0v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3M7.5 14h9',
        'building' => 'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16m0-12h2a2 2 0 0 1 2 2v10M8 7h4m-4 4h4m-4 4h4M3 21h18',
        'image' => 'M4 5h16v14H4V5Zm0 10 4-4 4 4 3-3 5 5M15 9h.01',
        'ticket' => 'M3 8a2 2 0 0 0 0 4v4h18v-4a2 2 0 0 1 0-4V4H3v4Zm11-4v12',
        'book' => 'M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2V5Zm0 14a2 2 0 0 1 2-2h13',
        'layers' => 'M12 3 3 8l9 5 9-5-9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5',
        'hospital' => 'M4 21V6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v15M3 21h18M12 8v6m-3-3h6M10 21v-3h4v3',
        'stethoscope' => 'M6 3v5a4 4 0 0 0 8 0V3m-4 9v3a5 5 0 0 0 10 0v-2m0-2a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z',
        'chart' => 'M4 20V10m6 10V4m6 16v-7m6 7H2',
        'trend' => 'M3 17l6-6 4 4 8-8m-5 0h5v5',
        'users' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm13 9v-1a4 4 0 0 0-3-3.87M16 4.13a3 3 0 0 1 0 5.75',
        'chat' => 'M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z',
        'calendar' => 'M4 6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14H4V6Zm0 4h16M8 3v4m8-4v4',
        'bell' => 'M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9m-4.3 13a2 2 0 0 1-3.4 0',
        'shield' => 'M12 3 20 6v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Z',
        'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4l3 2',
    ];

    $navBadges = $navBadges ?? [];
    $pendingOrders = $navBadges['orders'] ?? 0;
    $ordersRoute = $isAdminPortal ? 'admin.orders.index' : 'franchise.orders.index';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title ?? 'Dashboard'); ?> · Susthayan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <style>
        /* Guaranteed sidebar positioning, independent of the Tailwind
           build - see the lg:sticky/lg:h-screen utility classes below,
           which need a fresh `npm run build` to exist as compiled CSS
           at all. This rule works immediately either way. */
        @media (min-width: 1024px) {
            #admin-sidebar {
                position: sticky;
                top: 0;
                height: 100vh;
                transform: none;
            }
        }
    </style>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

</head>
<body class="portal h-full font-body text-[15px] text-ink" x-data="{ mobileNavOpen: false }">
    <div class="min-h-full lg:grid lg:grid-cols-[16.5rem_1fr]">

        
        <aside
            id="admin-sidebar"
            class="sidebar-surface fixed inset-y-0 left-0 z-40 flex w-[16.5rem] -translate-x-full flex-col text-white shadow-2xl shadow-forest-950/30 transition-transform duration-300 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 lg:shadow-none"
            :class="{ '!translate-x-0': mobileNavOpen }"
        >
            <div class="flex h-[4.5rem] flex-shrink-0 items-center gap-3 px-6">
                <span class="relative inline-flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-lime-300 via-primary-400 to-primary-600 shadow-lg shadow-primary-900/40">
                    <svg viewBox="0 0 24 24" fill="none" class="h-4.5 w-4.5" aria-hidden="true">
                        <path d="M12 4v16M4 12h16" stroke="white" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>
                    <span class="block font-display text-[1.05rem] font-bold leading-none tracking-tight">Susthayan</span>
                    <span class="mt-1 block text-[10px] font-semibold uppercase tracking-[0.18em] text-lime-300/80"><?php echo e($isAdminPortal ? 'Admin' : 'Franchise'); ?></span>
                </span>
            </div>

            <nav class="nav-scroll flex-1 space-y-5 overflow-y-auto px-3 pb-6 pt-2">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $navSections; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $heading => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <div>
                        <p class="px-3 pb-2 text-[10.5px] font-semibold uppercase tracking-[0.16em] text-white/35"><?php echo e($heading); ?></p>
                        <div class="space-y-0.5">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <?php
                                    $isActive = request()->routeIs(...explode('|', $item['active'] ?? $item['route']));
                                    $badge = isset($item['badge']) ? ($navBadges[$item['badge']] ?? 0) : 0;
                                ?>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($item['live'] && Route::has($item['route'])): ?>
                                    <a
                                        href="<?php echo e(route($item['route'])); ?>"
                                        class="nav-link"
                                        <?php if($isActive): ?> aria-current="page" <?php endif; ?>
                                    >
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($icons[$item['icon'] ?? ''])): ?>
                                            <svg viewBox="0 0 24 24" fill="none" class="h-[18px] w-[18px]" aria-hidden="true">
                                                <path d="<?php echo e($icons[$item['icon']]); ?>" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                        <span class="flex-1 truncate"><?php echo e($item['label']); ?></span>
                                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($badge > 0): ?>
                                            <span class="count-badge <?php echo e($item['badge'] === 'orders' ? 'count-badge-live' : ''); ?>" title="<?php echo e($badge); ?> pending"><?php echo e($badge > 99 ? '99+' : $badge); ?></span>
                                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="flex items-center justify-between rounded-lg px-3 py-2 text-sm text-white/35">
                                        <?php echo e($item['label']); ?>

                                        <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide">Soon</span>
                                    </span>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </div>
                    </div>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </nav>

            <div class="flex-shrink-0 border-t border-white/10 p-4">
                <div class="flex items-center gap-3 rounded-xl bg-white/[0.06] px-3 py-2.5 ring-1 ring-white/10">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-white/10 font-display text-sm font-semibold text-lime-300">
                        <?php echo e(Str::of($user->name)->substr(0, 1)->upper()); ?>

                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-xs font-semibold text-white/90"><?php echo e($user->name); ?></span>
                        <span class="block truncate text-[11px] text-white/45">
                            <?php echo e($isAdminPortal ? 'Admin Portal' : 'Franchise Portal'); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($user->franchise): ?> · <?php echo e($user->franchise->name); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </span>
                    </span>
                </div>
            </div>
        </aside>

        <div
            x-show="mobileNavOpen"
            x-cloak
            x-transition.opacity
            @click="mobileNavOpen = false"
            class="fixed inset-0 z-30 bg-forest-950/40 backdrop-blur-sm lg:hidden"
        ></div>

        
        <div class="flex min-h-full min-w-0 flex-col">
            <header class="header-glass sticky top-0 z-20 flex h-[4.5rem] items-center justify-between gap-4 px-4 sm:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button @click="mobileNavOpen = true" class="rounded-lg p-2 text-ink-muted hover:bg-white/70 lg:hidden" aria-label="Open navigation">
                        <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <div class="min-w-0">
                        <p class="hidden text-[11px] font-semibold uppercase tracking-[0.16em] text-primary-600/80 sm:block"><?php echo e(now()->format('l, d M Y')); ?></p>
                        <h1 class="truncate font-display text-lg font-semibold leading-tight"><?php echo e($title ?? 'Dashboard'); ?></h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has($ordersRoute)): ?>
                        <a
                            href="<?php echo e(route($ordersRoute, ['status' => 'confirmed'])); ?>"
                            class="group hidden items-center gap-2.5 rounded-xl border border-white/80 bg-white/60 py-1.5 pl-2 pr-3 text-sm shadow-sm transition hover:bg-white sm:flex"
                            title="Confirmed orders waiting to be prepared"
                        >
                            <span class="relative flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-primary-400 to-primary-600 text-white">
                                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="<?php echo e($icons['bell']); ?>" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($pendingOrders > 0): ?>
                                    <span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-lime-400 ring-2 ring-white" style="animation: portal-pulse-ring 1.8s ease-out infinite"></span>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </span>
                            <span class="leading-tight">
                                <span class="block font-display font-semibold"><?php echo e($pendingOrders); ?></span>
                                <span class="block text-[11px] text-ink-muted">pending <?php echo e(Str::plural('order', $pendingOrders)); ?></span>
                            </span>
                        </a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" @click.outside="open = false" class="flex items-center gap-2.5 rounded-xl px-2 py-1.5 transition hover:bg-white/70">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-primary-50 to-lime-100 font-display text-sm font-semibold text-primary-700 ring-1 ring-primary-100">
                                <?php echo e(Str::of($user->name)->substr(0, 1)->upper()); ?>

                            </span>
                            <span class="hidden text-left md:block">
                                <span class="block text-sm font-medium leading-none"><?php echo e($user->name); ?></span>
                                <span class="mt-1 block text-xs text-ink-muted"><?php echo e($user->getRoleNames()->first()); ?></span>
                            </span>
                            <svg viewBox="0 0 24 24" fill="none" class="hidden h-4 w-4 text-ink-muted transition-transform md:block" :class="open && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="glass glass-pop absolute right-0 mt-2 w-48 origin-top-right rounded-xl border py-1.5"
                        >
                            <form method="POST" action="<?php echo e(route('logout')); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-ink transition hover:bg-primary-50/70">
                                    <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 text-ink-muted"><path d="M15 17l5-5-5-5M20 12H9m4 9H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    Sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="portal-main flex-1 px-4 py-8 sm:px-8">
                <?php echo e($slot); ?>

            </main>
        </div>
    </div>
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts(); ?>

</body>
</html>
<?php /**PATH /var/www/susthayan/susthayan/resources/views/components/layouts/app.blade.php ENDPATH**/ ?>