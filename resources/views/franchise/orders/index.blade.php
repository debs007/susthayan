<x-layouts.app title="Orders">
    @if (session('success'))
        <div class="mb-6 flex items-center gap-2 rounded-lg border border-success-500/30 bg-success-50 px-4 py-2.5 text-sm text-success-600">
            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 flex-shrink-0"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @error('status')
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $message }}</div>
    @enderror
    @error('delivery')
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $message }}</div>
    @enderror

    @php
        $keep = request()->only(['search', 'from', 'to']);
        $statusFilters = ['' => 'All', 'confirmed' => 'Confirmed', 'preparing' => 'Preparing', 'ready_for_dispatch' => 'Ready for dispatch', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered', 'picked_up' => 'Picked up', 'cancelled' => 'Cancelled'];
    @endphp

    <x-portal.page-header title="Store orders" highlight="orders" subtitle="Everything assigned to your store - newest first.">
        <x-slot:actions>
            <a href="{{ route('franchise.orders.export', request()->except('page')) }}" class="inline-flex items-center gap-2 rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">
                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Export CSV
            </a>
        </x-slot:actions>
    </x-portal.page-header>

    <div class="mb-4 flex flex-wrap gap-1.5 text-sm">
        @foreach ($statusFilters as $value => $label)
            @php $active = (string) request('status') === $value; @endphp
            <a
                href="{{ route('franchise.orders.index', array_filter([...$keep, 'status' => $value])) }}"
                class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 font-medium transition {{ $active ? 'bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow-md shadow-primary-900/20' : 'border border-white/80 bg-white/55 text-ink-muted hover:bg-white hover:text-primary-700' }}"
            >
                {{ $label }}
                @if ($value === 'confirmed' && ($navBadges['orders'] ?? 0) > 0)
                    <span class="count-badge {{ $active ? 'count-badge-muted' : 'count-badge-live' }}">{{ $navBadges['orders'] }}</span>
                @endif
            </a>
        @endforeach
    </div>

    <form method="GET" class="glass mb-6 flex flex-wrap items-end gap-3 rounded-xl border p-4">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, customer, mobile" class="w-56 rounded-lg border border-border px-3 py-2 text-sm">
        </div>
        <x-portal.date-range label="Placed between" />
        <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
        @if (request()->hasAny(['search', 'from', 'to']))
            <a href="{{ route('franchise.orders.index', array_filter(['status' => request('status')])) }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="rounded-xl border border-border bg-canvas-raised">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                    <th class="px-5 py-3 font-medium">Order</th>
                    <th class="px-5 py-3 font-medium">Channel</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 text-right font-medium">Total</th>
                    <th class="px-5 py-3 font-medium">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-5 py-3">
                            <a href="{{ route('franchise.orders.show', $order) }}" class="font-code text-xs font-medium text-primary-600 hover:underline">#HP-{{ $order->id }}</a>
                            <p class="text-xs text-ink-muted">
                                @if ($order->order_type === 'lab_test' && $order->labTestBookings->isNotEmpty())
                                    {{ $order->labTestBookings->first()->labTest?->name ?? 'Lab test' }}{{ $order->labTestBookings->count() > 1 ? ' +'.($order->labTestBookings->count() - 1).' more' : '' }}
                                @elseif ($order->order_type === 'appointment' && $order->appointmentBooking)
                                    Dr. {{ $order->appointmentBooking->doctor?->name ?? '—' }}
                                @else
                                    {{ $order->items->count() }} item{{ $order->items->count() === 1 ? '' : 's' }}
                                @endif
                            </p>
                        </td>
                        <td class="px-5 py-3">
                            <span class="badge badge-sage">{{ $order->fulfillment_type->value }}</span>
                        </td>
                        <td class="px-5 py-3">
                            <x-portal.status-badge :status="$order->status" />
                        </td>
                        <td class="px-5 py-3 text-right font-code text-xs">₹{{ number_format($order->total_amount, 2) }}</td>
                        <td class="px-5 py-3">
                            @if (($nextStatuses[$order->id] ?? []) !== [])
                                <form method="POST" action="{{ route('franchise.orders.status', $order) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="rounded-lg border border-border px-2 py-1.5 text-xs focus:border-primary-500 focus:outline-none">
                                        @foreach ($nextStatuses[$order->id] as $next)
                                            <option value="{{ $next }}">Mark {{ str_replace('_', ' ', $next) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-primary-600">Go</button>
                                </form>
                            @endif

                            @if ($order->status->value === 'ready_for_dispatch' && $order->fulfillment_type->value === 'delivery' && $order->deliveryAssignments->isEmpty())
                                <form method="POST" action="{{ route('franchise.orders.assign-delivery', $order) }}" class="mt-2 flex items-center gap-2">
                                    @csrf
                                    <select name="delivery_agent_id" class="rounded-lg border border-border px-2 py-1.5 text-xs focus:border-primary-500 focus:outline-none" required>
                                        <option value="">Assign to...</option>
                                        @foreach ($deliveryAgents as $agent)
                                            <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-lg bg-honey-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-honey-600">Assign</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-ink-muted">No orders match this filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($orders->hasPages())
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
</x-layouts.app>
