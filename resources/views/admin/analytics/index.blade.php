@php
    $q = $filters->query();
    $inr = fn ($v, int $decimals = 0) => '₹'.number_format((float) $v, $decimals);
    $num = fn ($v) => number_format((float) $v);
    $exportUrl = fn (string $section, array $extra = []) => route('admin.analytics.export', ['section' => $section] + $q + ['segment_by' => $dimension] + $extra);
    $storeName = $filters->franchiseId ? ($stores->firstWhere('id', $filters->franchiseId)?->name ?? 'Store') : 'All stores';
    $channelName = $filters->channel ? $channels[$filters->channel] : 'All channels';
    $period = $filters->from->format('d M Y').' – '.$filters->to->format('d M Y');
    $since = fn (?string $at) => $at ? \Carbon\Carbon::parse($at)->diffForHumans(['parts' => 1]) : '—';

    $icons = [
        'rupee' => 'M7 5h10M7 9h10M7 5c5 0 5 8 0 8l7 7',
        'cart' => 'M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.76L21 8H6m3 12.5a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm9 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z',
        'pill' => 'm10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7ZM8.5 8.5l7 7',
        'users' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1m20 0v-1a4 4 0 0 0-3-3.87M15 3.13a4 4 0 0 1 0 7.75M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
        'basket' => 'M5 9h14l-1.5 10a1 1 0 0 1-1 .9h-9a1 1 0 0 1-1-.9L5 9Zm4 0 3-5 3 5',
        'repeat' => 'M17 2l4 4-4 4M3 11V9a3 3 0 0 1 3-3h15M7 22l-4-4 4-4m14-1v2a3 3 0 0 1-3 3H3',
        'download' => 'M12 4v11m0 0 4-4m-4 4-4-4M5 20h14',
        'alert' => 'M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z',
    ];

    $stockBadge = fn (string $status) => match ($status) {
        'out' => ['badge-red', 'Out of stock'],
        'critical' => ['badge-amber', 'Under 7 days'],
        'low' => ['badge-lime', 'Under 14 days'],
        default => ['badge-sage', 'Empty shelf'],
    };
@endphp

<x-layouts.app title="Analytics">
    <script>
        function analyticsPage(config) {
            return {
                tab: config.tab,
                sheetUrl: config.sheetUrl,
                sheet: { open: false, loading: false, error: false, title: '', html: '' },
                request: 0,
                async openSheet(type, key, title) {
                    const ticket = ++this.request;
                    this.sheet = { open: true, loading: true, error: false, title, html: '' };
                    try {
                        const url = new URL(this.sheetUrl, window.location.origin);
                        url.searchParams.set('type', type);
                        url.searchParams.set('key', key);
                        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } });
                        if (!res.ok) throw new Error(res.status);
                        const html = await res.text();
                        if (ticket !== this.request) return;
                        this.sheet.html = html;
                    } catch (e) {
                        if (ticket === this.request) this.sheet.error = true;
                    }
                    if (ticket === this.request) {
                        this.sheet.loading = false;
                        this.$nextTick(() => this.$refs.sheetBody && (this.$refs.sheetBody.scrollTop = 0));
                    }
                },
                closeSheet() {
                    this.sheet.open = false;
                },
            };
        }
    </script>

    <div
        x-data="analyticsPage({ tab: @js($tab), sheetUrl: @js(route('admin.analytics.sheet', $q + ['segment_by' => $dimension])) })"
        x-effect="document.body.classList.toggle('overflow-hidden', sheet.open)"
        @keydown.escape.window="closeSheet()"
    >
        <x-portal.page-header
            title="Sales & marketing analytics"
            highlight="analytics"
            subtitle="What sells, where, to whom - and what's about to run out. Every list opens into a detailed sheet and downloads as a spreadsheet."
        />

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.analytics.index') }}" class="glass mb-3 flex flex-wrap items-end gap-3 rounded-xl border p-4">
            <input type="hidden" name="tab" :value="tab" value="{{ $tab }}">
            <input type="hidden" name="segment_by" value="{{ $dimension }}">

            <x-portal.date-range :from="$filters->from->toDateString()" :to="$filters->to->toDateString()" label="Sold between" />

            <div>
                <label for="an-store" class="mb-1 block text-xs font-medium text-ink-muted">Store</label>
                <select id="an-store" name="franchise_id" onchange="this.form.requestSubmit()" class="h-[2.65rem] min-w-[13rem] rounded-xl border border-border bg-white/70 px-3 text-sm shadow-sm">
                    <option value="">All stores</option>
                    @foreach ($stores as $store)
                        <option value="{{ $store->id }}" @selected($filters->franchiseId === $store->id)>
                            {{ $store->name }}{{ $store->type !== 'standard' ? ' · '.$store->typeLabel() : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="an-channel" class="mb-1 block text-xs font-medium text-ink-muted">Channel</label>
                <select id="an-channel" name="channel" onchange="this.form.requestSubmit()" class="h-[2.65rem] min-w-[10rem] rounded-xl border border-border bg-white/70 px-3 text-sm shadow-sm">
                    <option value="">All channels</option>
                    @foreach ($channels as $key => $label)
                        <option value="{{ $key }}" @selected($filters->channel === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="h-[2.65rem] rounded-xl bg-primary-500 px-5 text-sm font-semibold text-white">Apply</button>
            @if ($filters->franchiseId || $filters->channel || request()->filled('from') || request()->filled('to'))
                <a href="{{ route('admin.analytics.index', ['tab' => $tab]) }}" class="h-[2.65rem] rounded-xl px-3 text-sm font-medium leading-[2.65rem] text-ink-muted hover:text-ink">Reset</a>
            @endif
        </form>
        <p class="mb-5 text-xs text-ink-muted">
            <span class="font-semibold text-ink">{{ $period }}</span> · {{ $filters->days() }} {{ Str::plural('day', $filters->days()) }} · {{ $storeName }} · {{ $channelName }}.
            Sales are paid product orders that weren't cancelled or refunded, counted on the day they were placed. Changes compare with the {{ $filters->days() }} days before.
        </p>

        <x-portal.tabs :tabs="$tabs" :active="$tab" class="mb-6" />

        {{-- ============================================================ --}}
        {{-- Overview                                                       --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'overview'" @if ($tab !== 'overview') x-cloak @endif class="space-y-6">
            <div class="list-rise grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <x-portal.stat label="Revenue" :value="$inr($overview['revenue'])" :icon="$icons['rupee']" tone="emerald">
                    <x-portal.delta :value="$overview['revenueChange']" />
                </x-portal.stat>
                <x-portal.stat label="Orders" :value="$num($overview['orders'])" :icon="$icons['cart']" tone="mint">
                    <x-portal.delta :value="$overview['ordersChange']" />
                </x-portal.stat>
                <x-portal.stat label="Medicines sold (units)" :value="$num($overview['units'])" :icon="$icons['pill']" tone="lime">
                    <x-portal.delta :value="$overview['unitsChange']" />
                </x-portal.stat>
                <x-portal.stat label="Customers" :value="$num($overview['customers'])" :icon="$icons['users']" tone="forest">
                    <x-portal.delta :value="$overview['customersChange']" />
                </x-portal.stat>
                <x-portal.stat label="Average order value" :value="$inr($overview['aov'], 2)" :icon="$icons['basket']" tone="emerald" hint="Revenue ÷ orders in this period" />
                <x-portal.stat label="Repeat customers" :value="$customers['repeatRate'].'%'" :icon="$icons['repeat']" tone="mint" :hint="$num($customers['repeat']).' of '.$num($customers['total']).' customers ordered 2+ times'" />
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <div class="mb-2 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base font-semibold">Sales per {{ $overview['trend']['granularity'] }}</h3>
                        <p class="text-xs text-ink-muted">Revenue of orders placed each {{ $overview['trend']['granularity'] }}. Hover a column for orders.</p>
                    </div>
                    <a href="{{ $exportUrl('trend') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <x-portal.revenue-chart :series="$overview['trend']" empty="No sales in this period." />
            </div>

            <div class="grid items-start gap-6 lg:grid-cols-3">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">Revenue by store</h3>
                    <p class="mb-3 text-xs text-ink-muted">Head office and every franchise.</p>
                    <x-portal.bar-list label="Revenue by store" :rows="$overview['stores']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'sub' => $r['type'] === \App\Models\Franchise::TYPE_SUPER ? 'Super franchise' : null,
                        'tip' => [$num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ])" />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="mb-3 font-display text-base font-semibold">Revenue by channel</h3>
                    <x-portal.bar-list label="Revenue by channel" :ranked="false" :rows="$overview['channels']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'tip' => [$num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ])" />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">New vs returning</h3>
                    <p class="mb-3 text-xs text-ink-muted">Registered customers - new means their first-ever order was in this period.</p>
                    <x-portal.bar-list label="New vs returning customers" :ranked="false" :rows="[
                        ['label' => 'Returning customers', 'value' => $overview['returningCustomers'], 'display' => $num($overview['returningCustomers'])],
                        ['label' => 'New customers', 'value' => $overview['newCustomers'], 'display' => $num($overview['newCustomers'])],
                    ]" empty="No registered customers ordered in this period." />
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="font-display text-base font-semibold">Top 5 medicines</h3>
                        <button type="button" @click="tab = 'medicines'" class="text-xs font-semibold text-primary-600 hover:text-primary-700">All medicines &rarr;</button>
                    </div>
                    <x-portal.bar-list label="Top 5 medicines by units" :rows="$medicines->take(5)->map(fn ($r) => [
                        'label' => $r['name'],
                        'value' => $r['units'],
                        'display' => $num($r['units']).' units',
                        'tip' => [$inr($r['revenue']).' revenue', $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                    ])" />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h3 class="font-display text-base font-semibold">Top 5 areas</h3>
                        <button type="button" @click="tab = 'areas'" class="text-xs font-semibold text-primary-600 hover:text-primary-700">All areas &rarr;</button>
                    </div>
                    <x-portal.bar-list label="Top 5 areas by orders" :rows="$areas->take(5)->map(fn ($r) => [
                        'label' => $r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode'],
                        'sub' => $r['city'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['value']).' revenue', $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'area', 'key' => $r['pincode'], 'title' => ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : '')],
                    ])" />
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- Medicines                                                      --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'medicines'" @if ($tab !== 'medicines') x-cloak @endif class="space-y-6">
            <div class="grid gap-6 lg:grid-cols-5">
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-3" x-data="{ rank: 'units' }">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-display text-base font-semibold">Best-selling medicines</h3>
                            <p class="text-xs text-ink-muted">Top 10 - tap one for where it sells and who buys it.</p>
                        </div>
                        <div class="flex rounded-lg border border-border bg-white/60 p-0.5 text-xs font-semibold" role="group" aria-label="Rank by">
                            <button type="button" @click="rank = 'units'" :class="rank === 'units' ? 'bg-primary-500 text-white shadow' : 'text-ink-muted hover:text-ink'" class="rounded-md px-3 py-1.5 transition">Units</button>
                            <button type="button" @click="rank = 'revenue'" :class="rank === 'revenue' ? 'bg-primary-500 text-white shadow' : 'text-ink-muted hover:text-ink'" class="rounded-md px-3 py-1.5 transition">Revenue</button>
                        </div>
                    </div>
                    <div x-show="rank === 'units'">
                        <x-portal.bar-list label="Top 10 medicines by units sold" :rows="$medicines->take(10)->map(fn ($r) => [
                            'label' => $r['name'],
                            'sub' => $r['category'],
                            'value' => $r['units'],
                            'display' => $num($r['units']).' units',
                            'tip' => [$inr($r['revenue']).' revenue', $num($r['orders']).' '.Str::plural('order', $r['orders']).' · '.$num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                            'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                        ])" empty="No medicines sold in this period." />
                    </div>
                    <div x-show="rank === 'revenue'" x-cloak>
                        <x-portal.bar-list label="Top 10 medicines by revenue" :rows="$medicinesByRevenue->map(fn ($r) => [
                            'label' => $r['name'],
                            'sub' => $r['category'],
                            'value' => $r['revenue'],
                            'display' => $inr($r['revenue']),
                            'tip' => [$num($r['units']).' units', $num($r['orders']).' '.Str::plural('order', $r['orders']).' · '.$num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                            'sheet' => ['type' => 'medicine', 'key' => $r['id'], 'title' => $r['name']],
                        ])" empty="No medicines sold in this period." />
                    </div>
                </div>

                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-2">
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display text-base font-semibold">Revenue by category</h3>
                            <p class="text-xs text-ink-muted">Sub-categories roll up into their main category.</p>
                        </div>
                        <a href="{{ $exportUrl('categories') }}" class="rounded-lg border border-border p-1.5 text-primary-700" title="Download sheet" aria-label="Download categories sheet">
                            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                    <x-portal.bar-list label="Revenue by category" :rows="$categories->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $inr($r['value']),
                        'tip' => [$num($r['units']).' units', $num($r['orders']).' '.Str::plural('order', $r['orders'])],
                    ])" />
                </div>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="font-display text-base font-semibold">All medicines, ranked</h3>
                        <p class="text-xs text-ink-muted">Top {{ $medicines->count() }} by units sold. The download has every medicine.</p>
                    </div>
                    <a href="{{ $exportUrl('medicines') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">#</th>
                                <th class="px-3 py-2.5">Medicine</th>
                                <th class="px-3 py-2.5">Category</th>
                                <th class="px-3 py-2.5 text-right">Units</th>
                                <th class="px-3 py-2.5 text-right">Revenue</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Customers</th>
                                <th class="px-5 py-2.5 text-right">vs previous</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($medicines as $r)
                                <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('medicine', @js((string) $r['id']), @js($r['name']))">
                                    <td class="px-5 py-2.5 font-code text-xs text-ink-muted">{{ $r['rank'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" class="text-left font-medium text-ink hover:text-primary-700" @click.stop="openSheet('medicine', @js((string) $r['id']), @js($r['name']))">{{ $r['name'] }}</button>
                                        @if ($r['rx'])
                                            <span class="badge badge-plain badge-mint ml-1 align-middle">Rx</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-xs text-ink-muted">{{ $r['category'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs font-semibold">{{ $num($r['units']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $inr($r['revenue']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $num($r['orders']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $num($r['customers']) }}</td>
                                    <td class="px-5 py-2.5 text-right text-xs">
                                        @if ($r['growth'] === null)
                                            <span class="badge badge-plain badge-lime">New</span>
                                        @else
                                            <x-portal.delta :value="$r['growth']" suffix="" class="justify-end" />
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-ink-muted">No medicines sold in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- Areas                                                          --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'areas'" @if ($tab !== 'areas') x-cloak @endif class="space-y-6">
            <div class="grid gap-6 lg:grid-cols-5">
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-3">
                    <h3 class="font-display text-base font-semibold">Areas that order the most</h3>
                    <p class="mb-3 text-xs text-ink-muted">By delivery pincode. Pickup and walk-in orders count at the store's own pincode.</p>
                    <x-portal.bar-list label="Top 10 pincodes by orders" :rows="$areas->take(10)->map(fn ($r) => [
                        'label' => $r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode'],
                        'sub' => $r['city'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['value']).' revenue · avg '.$inr($r['aov']), $num($r['customers']).' '.Str::plural('customer', $r['customers'])],
                        'sheet' => ['type' => 'area', 'key' => $r['pincode'], 'title' => ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : '')],
                    ])" empty="No orders in this period." />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-2">
                    <h3 class="mb-3 font-display text-base font-semibold">Orders by city</h3>
                    <x-portal.bar-list label="Orders by city" :rows="$cities->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']),
                        'tip' => [$inr($r['value']).' revenue'],
                    ])" />
                </div>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="font-display text-base font-semibold">All areas</h3>
                        <p class="text-xs text-ink-muted">Top {{ $areas->count() }} pincodes. "At store" is pickup and walk-in orders counted at the store's pincode.</p>
                    </div>
                    <a href="{{ $exportUrl('areas') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">#</th>
                                <th class="px-3 py-2.5">Pincode</th>
                                <th class="px-3 py-2.5">City</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Revenue</th>
                                <th class="px-3 py-2.5 text-right">Customers</th>
                                <th class="px-3 py-2.5 text-right">Avg order</th>
                                <th class="px-3 py-2.5 text-right">At store</th>
                                <th class="px-5 py-2.5 text-right">vs previous</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($areas as $r)
                                @php $areaTitle = ($r['pincode'] === 'Unknown' ? 'Pincode not recorded' : $r['pincode']).($r['city'] ? ' · '.$r['city'] : ''); @endphp
                                <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('area', @js($r['pincode']), @js($areaTitle))">
                                    <td class="px-5 py-2.5 font-code text-xs text-ink-muted">{{ $r['rank'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" class="font-code font-semibold text-ink hover:text-primary-700" @click.stop="openSheet('area', @js($r['pincode']), @js($areaTitle))">{{ $r['pincode'] === 'Unknown' ? 'Not recorded' : $r['pincode'] }}</button>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs">{{ $r['city'] ?: '—' }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs font-semibold">{{ $num($r['orders']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $inr($r['value']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $num($r['customers']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $inr($r['aov']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $num($r['atStore']) }}</td>
                                    <td class="px-5 py-2.5 text-right text-xs">
                                        @if ($r['growth'] === null)
                                            <span class="badge badge-plain badge-lime">New</span>
                                        @else
                                            <x-portal.delta :value="$r['growth']" suffix="" class="justify-end" />
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-5 py-10 text-center text-sm text-ink-muted">No orders in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- Customers                                                      --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'customers'" @if ($tab !== 'customers') x-cloak @endif class="space-y-6">
            <div class="list-rise grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-portal.stat label="Customers" :value="$num($customers['total'])" :icon="$icons['users']" hint="Registered, plus walk-ins who gave a phone number" />
                <x-portal.stat label="Repeat customers" :value="$num($customers['repeat'])" :icon="$icons['repeat']" tone="mint" :hint="$customers['repeatRate'].'% ordered 2+ times'" />
                <x-portal.stat label="Orders per customer" :value="number_format($customers['avgOrders'], 2)" :icon="$icons['cart']" tone="lime" hint="Average in this period" />
                <x-portal.stat label="Spend per customer" :value="$inr($customers['avgSpend'])" :icon="$icons['rupee']" tone="forest" hint="Average in this period" />
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-2">
                    <h3 class="font-display text-base font-semibold">How often customers order</h3>
                    <p class="mb-3 text-xs text-ink-muted">Customers by number of orders in this period.</p>
                    <x-portal.bar-list label="Customers by number of orders" :ranked="false" :rows="$customers['distribution']->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['value'],
                        'display' => $num($r['value']).' '.Str::plural('customer', $r['value']),
                    ])" empty="No customers in this period." />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5 lg:col-span-3">
                    <h3 class="font-display text-base font-semibold">Most repeat orders</h3>
                    <p class="mb-3 text-xs text-ink-muted">Tap a customer for their regular medicines and order history.</p>
                    <x-portal.bar-list label="Top 10 customers by orders" :rows="$customers['rows']->take(10)->map(fn ($r) => [
                        'label' => $r['name'],
                        'sub' => $r['type'] === 'walk-in' ? 'Walk-in' : $r['favourite'],
                        'value' => $r['orders'],
                        'display' => $num($r['orders']).' '.Str::plural('order', $r['orders']),
                        'tip' => [$inr($r['revenue']).' spent', 'Last order '.$since($r['lastAt'])],
                        'sheet' => ['type' => 'customer', 'key' => $r['key'], 'title' => $r['name']],
                    ])" empty="No customers in this period." />
                </div>
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="font-display text-base font-semibold">Customers by repeat orders</h3>
                        <p class="text-xs text-ink-muted">Top {{ $customers['rows']->count() }} of {{ $num($customers['total']) }}. The download has everyone, with phone numbers for campaigns.</p>
                    </div>
                    <a href="{{ $exportUrl('customers') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Download sheet
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">#</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Mobile</th>
                                <th class="px-3 py-2.5 text-right">Orders</th>
                                <th class="px-3 py-2.5 text-right">Spend</th>
                                <th class="px-3 py-2.5 text-right">Avg order</th>
                                <th class="px-3 py-2.5">Buys most</th>
                                <th class="px-5 py-2.5 text-right">Last order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($customers['rows'] as $r)
                                <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('customer', @js($r['key']), @js($r['name']))">
                                    <td class="px-5 py-2.5 font-code text-xs text-ink-muted">{{ $r['rank'] }}</td>
                                    <td class="px-3 py-2.5">
                                        <button type="button" class="text-left font-medium text-ink hover:text-primary-700" @click.stop="openSheet('customer', @js($r['key']), @js($r['name']))">{{ $r['name'] }}</button>
                                        @if ($r['type'] === 'walk-in')
                                            <span class="badge badge-plain badge-sage ml-1 align-middle">Walk-in</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 font-code text-xs">{{ $r['mobile'] }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs font-semibold">{{ $num($r['orders']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $inr($r['revenue']) }}</td>
                                    <td class="px-3 py-2.5 text-right font-code text-xs">{{ $inr($r['aov']) }}</td>
                                    <td class="px-3 py-2.5 text-xs">{{ $r['favourite'] ?? '—' }}</td>
                                    <td class="px-5 py-2.5 text-right text-xs text-ink-muted">{{ $since($r['lastAt']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-ink-muted">No customers in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- Stock alerts                                                   --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'stock'" @if ($tab !== 'stock') x-cloak @endif class="space-y-6" x-data="{ show: 'all' }">
            @if ($stockRisk['skippedSuper'])
                <div class="rounded-xl border border-border bg-canvas-raised px-5 py-10 text-center text-sm text-ink-muted">
                    This is a super franchise - its shelves never run out, so there's nothing to alert on. Pick another store or "All stores".
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach ([['out', 'Out of stock', 'Selling, but nothing left on the shelf'], ['critical', 'Under 7 days', 'Will run out within a week at this pace'], ['low', 'Under 14 days', 'Will run out within two weeks']] as [$status, $label, $hint])
                        @php [$badgeClass] = $stockBadge($status); @endphp
                        <button
                            type="button"
                            @click="show = show === '{{ $status }}' ? 'all' : '{{ $status }}'"
                            :class="show === '{{ $status }}' && 'ring-2 ring-primary-400'"
                            class="card-lift rounded-xl border border-border bg-canvas-raised p-5 text-left"
                        >
                            <span class="badge badge-plain badge-dot {{ $badgeClass }}">{{ $label }}</span>
                            <span class="mt-3 block font-display text-3xl font-semibold">{{ $num($stockRisk['counts'][$status]) }}</span>
                            <span class="mt-1 block text-xs text-ink-muted">{{ $hint }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="rounded-xl border border-border bg-canvas-raised">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="max-w-2xl">
                            <h3 class="font-display text-base font-semibold">Medicines going out of stock</h3>
                            <p class="text-xs text-ink-muted">
                                Days of cover = available now ÷ average daily sales over the selected period, per store. Reorder covers the next 30 days.
                                Head office never blocks a sale, but its shelf is what you restock through head office purchase orders. Super franchises are left out - they never run out.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.head-office.purchase-orders.create') }}" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">New head office PO</a>
                            <a href="{{ $exportUrl('stock') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                                <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Download sheet
                            </a>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 px-5 pb-3 text-xs font-semibold">
                        @foreach (['all' => 'All', 'out' => 'Out of stock', 'critical' => 'Under 7 days', 'low' => 'Under 14 days', 'depleted' => 'Empty shelf'] as $key => $label)
                            <button type="button" @click="show = '{{ $key }}'" :class="show === '{{ $key }}' ? 'bg-primary-500 text-white shadow' : 'bg-white/60 text-ink-muted hover:text-ink'" class="rounded-full border border-border px-3 py-1 transition">{{ $label }}</button>
                        @endforeach
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide">
                                    <th class="px-5 py-2.5">Status</th>
                                    <th class="px-3 py-2.5">Medicine</th>
                                    <th class="px-3 py-2.5">Store</th>
                                    <th class="px-3 py-2.5 text-right">Available</th>
                                    <th class="px-3 py-2.5 text-right">Sold</th>
                                    <th class="px-3 py-2.5 text-right">Per day</th>
                                    <th class="px-3 py-2.5">Cover (of 30 days)</th>
                                    <th class="px-5 py-2.5 text-right">Reorder</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @forelse ($stockRisk['rows']->take(300) as $r)
                                    @php
                                        [$badgeClass, $badgeLabel] = $stockBadge($r['status']);
                                        $coverPct = $r['cover'] === null ? 0 : min($r['cover'] / 30 * 100, 100);
                                        $meter = match ($r['status']) { 'out' => 'bg-danger-500', 'critical' => 'bg-honey-500', 'low' => 'bg-lime-400', default => 'bg-sage-400' };
                                    @endphp
                                    <tr x-show="show === 'all' || show === '{{ $r['status'] }}'">
                                        <td class="px-5 py-2.5"><span class="badge badge-plain badge-dot {{ $badgeClass }}">{{ $badgeLabel }}</span></td>
                                        <td class="px-3 py-2.5">
                                            <button type="button" class="text-left font-medium text-ink hover:text-primary-700" @click="openSheet('medicine', @js((string) $r['productId']), @js($r['name']))">{{ $r['name'] }}</button>
                                            <span class="block text-[11px] text-ink-muted">{{ $r['category'] }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-xs">{{ $r['store'] }}</td>
                                        <td class="px-3 py-2.5 text-right font-code text-xs font-semibold">{{ $num($r['available']) }}</td>
                                        <td class="px-3 py-2.5 text-right font-code text-xs">{{ $num($r['units']) }}</td>
                                        <td class="px-3 py-2.5 text-right font-code text-xs">{{ rtrim(rtrim(number_format($r['daily'], 2), '0'), '.') }}</td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex items-center gap-2">
                                                <span class="block h-2 w-24 overflow-hidden rounded-r-[4px] bg-primary-900/[0.06]" aria-hidden="true">
                                                    <span class="bar-grow-x block h-full rounded-r-[4px] {{ $meter }}" style="width: {{ $coverPct }}%"></span>
                                                </span>
                                                <span class="whitespace-nowrap font-code text-xs text-ink">{{ $r['cover'] === null ? '—' : rtrim(rtrim(number_format($r['cover'], 1), '0'), '.').' days' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-2.5 text-right font-code text-xs font-semibold">{{ $r['reorder'] > 0 ? $num($r['reorder']) : '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-ink-muted">Nothing is running low at the current pace of sales.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($stockRisk['rows']->count() > 300)
                        <p class="border-t border-border px-5 py-3 text-xs text-ink-muted">Showing the 300 most urgent of {{ $num($stockRisk['rows']->count()) }}. Download the sheet for the full list.</p>
                    @endif
                </div>
            @endif
        </section>

        {{-- ============================================================ --}}
        {{-- Segments                                                       --}}
        {{-- ============================================================ --}}
        <section x-show="tab === 'segments'" @if ($tab !== 'segments') x-cloak @endif class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-2xl text-sm text-ink-muted">
                    @if ($dimension === 'category')
                        Each customer goes into the medicine category they order most often (ties go to the one they spend more on). "Also buy" counts everyone who bought from the category at all - the wider audience for a campaign.
                    @else
                        Customers split by whether they buy prescription medicines, over-the-counter products, or both.
                    @endif
                </p>
                <div class="flex rounded-xl border border-border bg-white/60 p-1 text-xs font-semibold" role="group" aria-label="Segment customers by">
                    @foreach ($dimensions as $key => $label)
                        <a
                            href="{{ route('admin.analytics.index', $q + ['tab' => 'segments', 'segment_by' => $key]) }}"
                            class="rounded-lg px-3 py-1.5 transition {{ $dimension === $key ? 'bg-primary-500 text-white shadow' : 'text-ink-muted hover:text-ink' }}"
                            @if ($dimension === $key) aria-current="true" @endif
                        >{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            @php $segmentRows = $segments['segments']; @endphp

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="mb-3 font-display text-base font-semibold">Customers per segment</h3>
                    <x-portal.bar-list label="Customers per segment" :rows="$segmentRows->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['customers'],
                        'display' => $num($r['customers']).' '.Str::plural('customer', $r['customers']),
                        'tip' => array_filter([$dimension === 'category' ? $num($r['reach']).' bought from it at all' : null, $num($r['repeat']).' repeat']),
                        'sheet' => ['type' => 'segment', 'key' => $r['key'], 'title' => $r['label']],
                    ])" empty="No customers in this period." />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="mb-3 font-display text-base font-semibold">Spend per customer</h3>
                    <x-portal.bar-list label="Average spend per customer, by segment" :rows="$segmentRows->sortByDesc('avgSpend')->values()->map(fn ($r) => [
                        'label' => $r['label'],
                        'value' => $r['avgSpend'],
                        'display' => $inr($r['avgSpend']),
                        'tip' => [$inr($r['value']).' total', number_format($r['avgOrders'], 1).' orders each on average'],
                        'sheet' => ['type' => 'segment', 'key' => $r['key'], 'title' => $r['label']],
                    ])" empty="No customers in this period." />
                </div>
            </div>

            <div class="flex items-center justify-between gap-3">
                <h3 class="font-display text-base font-semibold">Segments</h3>
                <a href="{{ $exportUrl('segments') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                    <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Download summary
                </a>
            </div>
            <div class="list-rise grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($segmentRows as $r)
                    <div class="card-lift flex flex-col rounded-xl border border-border bg-canvas-raised p-5">
                        <div class="flex items-start justify-between gap-3">
                            <h4 class="font-display text-lg font-semibold leading-tight">{{ $r['label'] }}</h4>
                            @if ($r['loyal'])
                                <span class="badge badge-plain badge-emerald" title="Spend 70%+ of their money in this category">{{ $num($r['loyal']) }} loyal</span>
                            @endif
                        </div>
                        <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <div>
                                <dt class="text-xs text-ink-muted">Customers</dt>
                                <dd class="font-display text-xl font-semibold">{{ $num($r['customers']) }}</dd>
                            </div>
                            @if ($dimension === 'category')
                                <div>
                                    <dt class="text-xs text-ink-muted">Also buy it</dt>
                                    <dd class="font-display text-xl font-semibold">{{ $num($r['reach']) }}</dd>
                                </div>
                            @else
                                <div>
                                    <dt class="text-xs text-ink-muted">Repeat</dt>
                                    <dd class="font-display text-xl font-semibold">{{ $num($r['repeat']) }}</dd>
                                </div>
                            @endif
                            <div>
                                <dt class="text-xs text-ink-muted">Revenue</dt>
                                <dd class="font-code text-sm font-semibold">{{ $inr($r['value']) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-ink-muted">Avg spend · orders</dt>
                                <dd class="font-code text-sm font-semibold">{{ $inr($r['avgSpend']) }} · {{ number_format($r['avgOrders'], 1) }}</dd>
                            </div>
                        </dl>
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-border pt-4">
                            <button type="button" @click="openSheet('segment', @js($r['key']), @js($r['label']))" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white">Open segment</button>
                            <a href="{{ $exportUrl('segment', ['key' => $r['key']]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700">
                                <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Customer list
                            </a>
                            @if ($dimension === 'category' && $r['reach'] > $r['customers'])
                                <a href="{{ $exportUrl('segment', ['key' => $r['key'], 'audience' => 1]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700" title="Everyone who bought from {{ $r['label'] }}">
                                    <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="{{ $icons['download'] }}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    Whole audience
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl border border-dashed border-border px-5 py-10 text-center text-sm text-ink-muted md:col-span-2 xl:col-span-3">No customers in this period.</p>
                @endforelse
            </div>
        </section>

        {{-- ============================================================ --}}
        {{-- Search & web - loaded from Google the first time it's opened   --}}
        {{-- ============================================================ --}}
        <section
            x-show="tab === 'search'" @if ($tab !== 'search') x-cloak @endif
            x-data="{
                loaded: false, loading: false, failed: false, html: '',
                async load(refresh) {
                    this.loading = true; this.failed = false;
                    try {
                        const url = new URL(@js(route('admin.analytics.search', $q)), window.location.origin);
                        if (refresh) url.searchParams.set('refresh', '1');
                        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' } });
                        if (!res.ok) throw new Error(res.status);
                        this.html = await res.text();
                        this.loaded = true;
                    } catch (e) { this.failed = true; }
                    this.loading = false;
                },
            }"
            x-effect="if (tab === 'search' && !loaded && !loading && !failed) load(false)"
        >
            <div x-show="loading && !loaded" class="space-y-4" aria-live="polite">
                <span class="sr-only">Loading search data…</span>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="shimmer h-28 rounded-xl"></div><div class="shimmer h-28 rounded-xl"></div><div class="shimmer h-28 rounded-xl"></div><div class="shimmer h-28 rounded-xl"></div>
                </div>
                <div class="shimmer h-64 rounded-xl"></div>
            </div>
            <div x-show="failed" x-cloak class="rounded-xl border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">
                Couldn't load search data. <button type="button" class="font-semibold underline" @click="load(false)">Try again</button>
            </div>
            <div x-show="loaded" :class="loading && 'opacity-60 transition'" x-html="html"></div>
        </section>

        {{-- ============================================================ --}}
        {{-- Drill-down sheet (teleported to <body> so the page's entrance  --}}
        {{-- animation can't trap the fixed panel)                          --}}
        {{-- ============================================================ --}}
        <template x-teleport="body">
            <div x-show="sheet.open" x-cloak class="fixed inset-0 z-[70] flex justify-end" role="dialog" aria-modal="true" :aria-label="sheet.title">
                <div
                    class="absolute inset-0 bg-forest-950/30 backdrop-blur-[2px]"
                    @click="closeSheet()"
                    x-show="sheet.open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                ></div>
                <aside
                    class="sheet-panel relative flex h-full w-full max-w-2xl flex-col border-l border-white/80"
                    x-show="sheet.open"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="translate-x-full"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-border px-6 py-4">
                        <div class="min-w-0">
                            <p class="text-[10.5px] font-semibold uppercase tracking-[0.14em] text-ink-muted">{{ $period }} · {{ $storeName }} · {{ $channelName }}</p>
                            <h3 class="mt-0.5 truncate font-display text-xl font-semibold" x-text="sheet.title"></h3>
                        </div>
                        <button type="button" @click="closeSheet()" class="rounded-lg p-2 text-ink-muted transition hover:bg-primary-50 hover:text-ink" aria-label="Close">
                            <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </button>
                    </header>
                    <div class="flex-1 overflow-y-auto px-6 py-5" x-ref="sheetBody">
                        <div x-show="sheet.loading" class="space-y-4" aria-live="polite">
                            <span class="sr-only">Loading…</span>
                            <div class="grid grid-cols-3 gap-3">
                                <div class="shimmer h-20 rounded-xl"></div>
                                <div class="shimmer h-20 rounded-xl"></div>
                                <div class="shimmer h-20 rounded-xl"></div>
                            </div>
                            <div class="shimmer h-56 rounded-xl"></div>
                            <div class="shimmer h-40 rounded-xl"></div>
                        </div>
                        <div x-show="sheet.error" class="rounded-xl border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">
                            Couldn't load these details. Check your connection and try again.
                        </div>
                        <div x-show="!sheet.loading && !sheet.error" x-html="sheet.html"></div>
                    </div>
                </aside>
            </div>
        </template>
    </div>
</x-layouts.app>
