<x-layouts.app title="Dashboard">
    @php
        $icon = [
            'bag' => 'M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2',
            'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4',
            'box' => 'M21 8 12 3 3 8l9 5 9-5ZM3 8v8l9 5 9-5V8m-9 5v8',
            'clock' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v4l3 2',
        ];
        $firstName = (string) Str::of(auth()->user()->name)->before(' ');
    @endphp

    <x-portal.page-header
        :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.$firstName"
        :highlight="$firstName"
        :subtitle="auth()->user()->franchise?->name ? 'Today at '.auth()->user()->franchise->name.'.' : null"
    />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-portal.stat label="Today's orders" :value="$todaysOrderCount" :icon="$icon['bag']" tone="emerald" :href="route('franchise.orders.index')">
            @if ($orderChangeVsYesterday !== 0)
                <span class="font-medium {{ $orderChangeVsYesterday > 0 ? 'text-success-600' : 'text-danger-600' }}">{{ $orderChangeVsYesterday > 0 ? '↑' : '↓' }} {{ abs($orderChangeVsYesterday) }}</span> vs. yesterday
            @else
                Same as yesterday
            @endif
            @if (($navBadges['orders'] ?? 0) > 0)
                · <span class="badge badge-amber badge-dot badge-live ml-0.5">{{ $navBadges['orders'] }} to prepare</span>
            @endif
        </x-portal.stat>
        <x-portal.stat label="Prescriptions to handle" :value="$pendingPrescriptions" :icon="$icon['file']" :tone="$pendingPrescriptions > 0 ? 'amber' : 'lime'" :href="route('franchise.prescriptions.index')" hint="To review or turn into orders" />
        @if (auth()->user()->franchise?->isSuper())
            <x-portal.stat label="Stock" value="Always full" :icon="$icon['box']" tone="lime" :href="route('franchise.inventory.index')" hint="Super franchise - every product in stock" />
        @else
            <x-portal.stat label="Low stock" :value="$lowStockCount" :icon="$icon['box']" :tone="$lowStockCount > 0 ? 'amber' : 'mint'" :href="route('franchise.inventory.index')" hint="Products running low" />
        @endif
        <x-portal.stat label="Near-expiry batches" :value="$watchBatches->count()" :icon="$icon['clock']" :tone="$watchBatches->isNotEmpty() ? 'amber' : 'forest'" hint="Within 90 days" />
    </div>

    <x-portal.revenue-panel
        class="mt-6"
        :six="$revenueSix"
        :last="$revenueLast"
        :custom="$revenueCustom"
        :active="$revenueTab"
        :action="route('franchise.dashboard')"
        scope="your store"
    />

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="lg:col-span-3 rounded-xl border border-border bg-canvas-raised">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <h2 class="font-display font-semibold">Recent orders</h2>
                <a href="{{ route('franchise.orders.index') }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">View all →</a>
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
                    @forelse ($recentOrders as $order)
                        <tr>
                            <td class="px-5 py-3 font-code text-xs"><a href="{{ route('franchise.orders.show', $order) }}" class="font-medium text-primary-700 hover:underline">#HP-{{ $order->id }}</a></td>
                            <td class="px-5 py-3">{{ $order->user?->name ?? $order->walk_in_customer_name ?? 'Walk-in' }}</td>
                            <td class="px-5 py-3">
                                <x-portal.status-badge :status="$order->status" />
                            </td>
                            <td class="px-5 py-3 text-right font-code text-xs">₹{{ number_format($order->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-ink-muted">No orders yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="lg:col-span-2 rounded-xl border border-border bg-canvas-raised">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <h2 class="font-display font-semibold">Batches to watch</h2>
                <a href="{{ route('franchise.inventory.index') }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">View all →</a>
            </div>
            <ul class="list-rise divide-y divide-border">
                @forelse ($watchBatches as $batch)
                    <li class="freshness-{{ $batch->freshness }} flex items-center justify-between border-l-4 px-5 py-3">
                        <div>
                            <p class="text-sm font-medium">{{ $batch->product->name }}</p>
                            <p class="font-code text-xs text-ink-muted">{{ $batch->batch_no }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="freshness-dot h-2 w-2 rounded-full"></span>
                            <span class="text-xs text-ink-muted">{{ $batch->days_to_expiry }}d left</span>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-ink-muted">Nothing expiring soon.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-layouts.app>
