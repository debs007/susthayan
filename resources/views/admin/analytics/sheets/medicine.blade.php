@php
    $inr = fn ($v) => '₹'.number_format((float) $v);
    $num = fn ($v) => number_format((float) $v);
    $p = $d['product'];
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="badge badge-plain badge-emerald">{{ $p->category }}</span>
        <span class="badge badge-plain {{ $p->prescription_required ? 'badge-mint' : 'badge-lime' }}">{{ $p->prescription_required ? 'Prescription (Rx)' : 'Over the counter' }}</span>
        @if ($p->salt_composition)
            <span class="text-ink-muted">{{ $p->salt_composition }}</span>
        @endif
    </div>

    @include('admin.analytics.sheets._stats', ['stats' => [
        ['label' => 'Units sold', 'value' => $num($d['units'])],
        ['label' => 'Revenue', 'value' => $inr($d['revenue'])],
        ['label' => 'Orders', 'value' => $num($d['orders'])],
    ]])
    <p class="-mt-3 text-xs"><x-portal.delta :value="$d['growth']" suffix="in units vs previous period" /></p>

    <div class="rounded-xl border border-white/80 bg-white/60 p-4">
        <h4 class="font-display text-sm font-semibold">Sales of this medicine per {{ $d['trend']['granularity'] }}</h4>
        <x-portal.revenue-chart :series="$d['trend']" empty="Not sold in this period." />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <h4 class="mb-2 font-display text-sm font-semibold">Where it sells</h4>
            <x-portal.bar-list label="Units by area" :rows="$d['areas']->map(fn ($r) => [
                'label' => $r->pincode === 'Unknown' ? 'Not recorded' : $r->pincode,
                'sub' => $r->city,
                'value' => (int) $r->units,
                'display' => $num($r->units),
                'tip' => [$inr($r->revenue).' revenue'],
                'sheet' => ['type' => 'area', 'key' => $r->pincode, 'title' => ($r->pincode === 'Unknown' ? 'Pincode not recorded' : $r->pincode).($r->city ? ' · '.$r->city : '')],
            ])" empty="No sales in this period." />
        </div>
        <div>
            <h4 class="mb-2 font-display text-sm font-semibold">By store</h4>
            <x-portal.bar-list label="Units by store" :rows="$d['stores']->map(fn ($r) => [
                'label' => $r->name,
                'value' => (int) $r->units,
                'display' => $num($r->units),
                'tip' => [$inr($r->revenue).' revenue'],
            ])" empty="No sales in this period." />
        </div>
    </div>

    <div>
        <h4 class="mb-2 font-display text-sm font-semibold">Who buys it most</h4>
        <x-portal.bar-list label="Top buyers by units" :rows="$d['customers']->map(fn ($r) => [
            'label' => $r->name,
            'sub' => $r->mobile,
            'value' => (int) $r->units,
            'display' => $num($r->units).' units',
            'tip' => [$num($r->orders).' '.Str::plural('order', (int) $r->orders)],
            'sheet' => $r->identity !== 'p:' ? ['type' => 'customer', 'key' => $r->identity, 'title' => $r->name] : null,
        ])" empty="No buyers in this period." />
    </div>
</div>
