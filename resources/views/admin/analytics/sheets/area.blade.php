@php
    $inr = fn ($v) => '₹'.number_format((float) $v);
    $num = fn ($v) => number_format((float) $v);
@endphp

<div class="space-y-6">
    @if ($d['pincode'] === 'Unknown')
        <p class="rounded-lg border border-border bg-white/60 px-3 py-2 text-xs text-ink-muted">Orders with no delivery address at a store that has no pincode on file (usually head office counter or pickup sales).</p>
    @endif

    @include('admin.analytics.sheets._stats', ['stats' => [
        ['label' => 'Orders', 'value' => $num($d['orders'])],
        ['label' => 'Revenue', 'value' => $inr($d['revenue'])],
        ['label' => 'Avg order', 'value' => $d['orders'] > 0 ? $inr($d['revenue'] / $d['orders']) : '—'],
    ]])

    <div class="rounded-xl border border-white/80 bg-white/60 p-4">
        <h4 class="font-display text-sm font-semibold">Sales from this area per {{ $d['trend']['granularity'] }}</h4>
        <x-portal.revenue-chart :series="$d['trend']" empty="No orders from here in this period." />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <h4 class="mb-2 font-display text-sm font-semibold">Top medicines here</h4>
            <x-portal.bar-list label="Top medicines in this area" :rows="$d['medicines']->map(fn ($r) => [
                'label' => $r->name,
                'value' => (int) $r->units,
                'display' => $num($r->units),
                'tip' => [$inr($r->revenue).' revenue'],
                'sheet' => ['type' => 'medicine', 'key' => $r->id, 'title' => $r->name],
            ])" empty="Nothing sold here in this period." />
        </div>
        <div>
            <h4 class="mb-2 font-display text-sm font-semibold">Categories</h4>
            <x-portal.bar-list label="Revenue by category in this area" :rows="$d['categories']->map(fn ($r) => [
                'label' => $r->label,
                'value' => (float) $r->value,
                'display' => $inr($r->value),
            ])" empty="Nothing sold here in this period." />
        </div>
    </div>

    <div>
        <h4 class="mb-2 font-display text-sm font-semibold">Top customers here</h4>
        <x-portal.bar-list label="Top customers in this area by orders" :rows="$d['customers']->map(fn ($r) => [
            'label' => $r->name,
            'sub' => $r->mobile,
            'value' => (int) $r->orders,
            'display' => $num($r->orders).' '.Str::plural('order', (int) $r->orders),
            'tip' => [$inr($r->revenue).' spent'],
            'sheet' => $r->identity !== 'p:' ? ['type' => 'customer', 'key' => $r->identity, 'title' => $r->name] : null,
        ])" empty="No customers here in this period." />
    </div>
</div>
