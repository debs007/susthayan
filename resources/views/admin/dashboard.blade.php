<x-layouts.app title="Dashboard">
    @php
        $icon = [
            'rupee' => 'M7 5h10M7 9h10M9.5 5c3.5 0 5 1.8 5 4s-1.5 4-5 4H7l7 6',
            'bag' => 'M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2',
            'file' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4',
            'truck' => 'M3 6h11v10H3V6Zm11 3h4l3 3v4h-7M7.5 19.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z',
        ];
    @endphp

    <x-portal.page-header
        :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.Str::of(auth()->user()->name)->before(' ')"
        :highlight="(string) Str::of(auth()->user()->name)->before(' ')"
        subtitle="Here's how the network is doing today."
    />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-portal.stat label="Today's revenue" :value="'₹'.number_format($todaysRevenue, 0)" :icon="$icon['rupee']" tone="emerald">
            @if ($revenueChangePercent !== null)
                <span class="font-medium {{ $revenueChangePercent >= 0 ? 'text-success-600' : 'text-danger-600' }}">{{ $revenueChangePercent >= 0 ? '↑' : '↓' }} {{ abs($revenueChangePercent) }}%</span> vs. yesterday
            @else
                Delivered today
            @endif
        </x-portal.stat>
        <x-portal.stat label="Orders today" :value="$todaysOrderCount" :icon="$icon['bag']" tone="mint" :href="route('admin.orders.index')">
            across {{ $activeFranchiseCount }} active {{ Str::plural('franchise', $activeFranchiseCount) }}
            @if ($unassignedCount > 0)
                · <span class="badge badge-amber badge-dot badge-live ml-0.5">{{ $unassignedCount }} unassigned</span>
            @endif
        </x-portal.stat>
        <x-portal.stat label="Pending prescriptions" :value="$pendingPrescriptions" :icon="$icon['file']" :tone="$pendingPrescriptions > 0 ? 'amber' : 'lime'" :href="route('admin.prescriptions.index', ['status' => 'pending'])">
            {{ $pendingPrescriptions > 0 ? 'Needs review' : 'All caught up' }}
        </x-portal.stat>
        <x-portal.stat label="Delivery success rate" :value="$deliverySuccessRate !== null ? $deliverySuccessRate.'%' : '—'" :icon="$icon['truck']" tone="forest" hint="last 7 days" />
    </div>

    <x-portal.revenue-panel
        class="mt-6"
        :six="$revenueSix"
        :last="$revenueLast"
        :custom="$revenueCustom"
        :active="$revenueTab"
        :action="route('admin.dashboard')"
        scope="all franchises"
    />

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 class="font-display font-semibold">Recent orders</h2>
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">View all →</a>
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
                        @forelse ($recentOrders as $order)
                            <tr>
                                <td class="px-5 py-3 font-code text-xs font-medium"><a href="{{ route('admin.orders.show', $order) }}" class="text-primary-700 hover:underline">#HP-{{ $order->id }}</a></td>
                                <td class="px-5 py-3">{{ $order->user?->name ?? $order->walk_in_customer_name ?? 'Walk-in' }}</td>
                                <td class="px-5 py-3 text-ink-muted">{{ $order->franchise?->name ?? '—' }}</td>
                                <td class="px-5 py-3 text-right font-code text-xs">₹{{ number_format($order->total_amount, 2) }}</td>
                                <td class="px-5 py-3">
                                    <x-portal.status-badge :status="$order->status" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-ink-muted">No orders yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-4 font-display font-semibold">Hourly orders today</h2>
                @if ($hourlyOrders->sum() > 0)
                    @php $peak = max($hourlyOrders->max(), 1); @endphp
                    <div class="flex h-32 items-end gap-1">
                        @foreach ($hourlyOrders as $hour => $count)
                            <div class="group relative flex h-full flex-1 items-end">
                                <div
                                    class="mx-auto w-full max-w-[24px] rounded-t-[4px] transition group-hover:brightness-110 {{ $count > 0 ? 'bg-primary-500' : 'bg-primary-900/10' }}"
                                    style="height: {{ $count > 0 ? max(($count / $peak) * 100, 6) : 2 }}%"
                                ></div>
                                <div class="pointer-events-none absolute -top-7 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md border border-white/80 bg-white/95 px-2 py-1 text-[10px] text-ink-muted opacity-0 shadow transition-opacity group-hover:opacity-100">
                                    <span class="font-semibold text-ink">{{ $count }}</span> · {{ \Carbon\Carbon::createFromTime($hour)->format('ga') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between text-[10px] text-ink-muted">
                        <span>12am</span><span>6am</span><span>12pm</span><span>6pm</span><span>now</span>
                    </div>
                @else
                    <p class="py-8 text-center text-sm text-ink-muted">No orders yet today.</p>
                @endif
            </div>
        </div>

        <div class="rounded-xl border border-border bg-canvas-raised">
            <div class="border-b border-border px-5 py-4">
                <h2 class="font-display font-semibold">Recent activity</h2>
            </div>
            <div class="list-rise divide-y divide-border">
                @forelse ($recentActivity as $item)
                    <div class="flex gap-3 px-5 py-3 text-sm">
                        <span class="mt-1.5 h-2 w-2 flex-shrink-0 rounded-full bg-gradient-to-br from-lime-300 to-primary-500 ring-4 ring-primary-50" aria-hidden="true"></span>
                        <div>
                            <p>{{ $item['message'] }}</p>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ $item['timestamp']->diffForHumans() }}</p>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-ink-muted">Nothing to show yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
