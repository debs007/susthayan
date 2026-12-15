@php
    $inr = fn ($v) => '₹'.number_format((float) $v);
    $num = fn ($v) => number_format((float) $v);
    $date = fn (?string $at) => $at ? \Carbon\Carbon::parse($at)->format('d M Y') : '—';
    $profile = $d['profile'];

    // How regularly they come back, from their whole history.
    $gapDays = null;
    if ($d['lifetimeOrders'] > 1 && $d['firstAt'] && $d['lastAt']) {
        $gapDays = round(\Carbon\Carbon::parse($d['firstAt'])->diffInDays(\Carbon\Carbon::parse($d['lastAt'])) / ($d['lifetimeOrders'] - 1));
    }
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <span class="font-code font-semibold">{{ $profile->mobile ?? '—' }}</span>
            <span class="badge badge-plain {{ $d['isWalkIn'] ? 'badge-sage' : 'badge-emerald' }}">{{ $d['isWalkIn'] ? 'Walk-in (by phone)' : 'Registered customer' }}</span>
            @if (! $d['isWalkIn'] && $profile->created_at)
                <span class="text-xs text-ink-muted">since {{ $date($profile->created_at) }}</span>
            @endif
        </div>
        @if (! $d['isWalkIn'] && $profile->id)
            <a href="{{ route('admin.customers.show', $profile->id) }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Customer profile &rarr;</a>
        @endif
    </div>

    @include('admin.analytics.sheets._stats', ['stats' => [
        ['label' => 'Orders (all time)', 'value' => $num($d['lifetimeOrders'])],
        ['label' => 'Spent (all time)', 'value' => $inr($d['lifetimeRevenue'])],
        ['label' => 'Orders every', 'value' => $gapDays !== null ? $num(max($gapDays, 1)).' '.Str::plural('day', max($gapDays, 1)) : '—', 'hint' => 'on average'],
        ['label' => 'Last order', 'value' => $d['lastAt'] ? \Carbon\Carbon::parse($d['lastAt'])->diffForHumans(['parts' => 1]) : '—', 'hint' => 'first '.$date($d['firstAt'])],
    ]])

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <h4 class="font-display text-sm font-semibold">What they buy</h4>
            <p class="mb-2 text-[11px] text-ink-muted">Spend by category, this period.</p>
            <x-portal.bar-list label="Spend by category" :rows="$d['categories']->map(fn ($r) => [
                'label' => $r->label,
                'value' => (float) $r->value,
                'display' => $inr($r->value),
                'tip' => [$num($r->units).' units'],
            ])" empty="No purchases in this period." />
        </div>
        <div>
            <h4 class="font-display text-sm font-semibold">Regular medicines</h4>
            <p class="mb-2 text-[11px] text-ink-muted">All time, by how many orders they're in.</p>
            <x-portal.bar-list label="Medicines by number of orders" :rows="$d['medicines']->map(fn ($r) => [
                'label' => $r->name,
                'value' => (int) $r->orders,
                'display' => $num($r->orders).'×',
                'tip' => [$num($r->units).' units', 'Last bought '.$date($r->last_at)],
                'sheet' => ['type' => 'medicine', 'key' => $r->id, 'title' => $r->name],
            ])" empty="No purchases yet." />
        </div>
    </div>

    <div>
        <h4 class="mb-2 font-display text-sm font-semibold">Recent orders</h4>
        <div class="overflow-hidden rounded-xl border border-white/80 bg-white/60">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide">
                        <th class="px-4 py-2">Order</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Store</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-4 py-2 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($d['orders'] as $order)
                        <tr>
                            <td class="px-4 py-2"><a href="{{ route('admin.orders.show', $order->id) }}" class="font-code text-xs font-semibold text-primary-600 hover:text-primary-700">#{{ $order->id }}</a></td>
                            <td class="px-3 py-2 text-xs">{{ $date($order->created_at) }}</td>
                            <td class="px-3 py-2 text-xs">{{ $order->store ?? '—' }} <span class="text-ink-muted">· {{ $order->fulfillment_type === 'pos' ? 'walk-in' : $order->fulfillment_type }}</span></td>
                            <td class="px-3 py-2"><x-portal.status-badge :status="$order->status" /></td>
                            <td class="px-4 py-2 text-right font-code text-xs">{{ $inr($order->total_amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-ink-muted">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
