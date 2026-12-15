@php
    $inr = fn ($v) => '₹'.number_format((float) $v);
    $num = fn ($v) => number_format((float) $v);
    $s = $d['summary'];
    $exportBase = ['section' => 'segment', 'key' => $key, 'segment_by' => $d['dimension']] + $query;
    $members = $d['members'];
@endphp

<div class="space-y-6">
    @include('admin.analytics.sheets._stats', ['stats' => array_values(array_filter([
        ['label' => 'Customers', 'value' => $num($s['customers'])],
        $d['dimension'] === 'category' ? ['label' => 'Also buy it', 'value' => $num($s['reach']), 'hint' => 'bought from it at all'] : null,
        ['label' => 'Revenue', 'value' => $inr($s['value'])],
        ['label' => 'Avg spend', 'value' => $inr($s['avgSpend']), 'hint' => number_format($s['avgOrders'], 1).' orders each'],
    ]))])

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.analytics.export', $exportBase) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-500 px-3 py-2 text-xs font-semibold text-white">
            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Download customer list ({{ $num($s['customers']) }})
        </a>
        @if ($d['dimension'] === 'category' && $s['reach'] > $s['customers'])
            <a href="{{ route('admin.analytics.export', $exportBase + ['audience' => 1]) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-semibold text-primary-700">
                <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Whole audience ({{ $num($s['reach']) }})
            </a>
        @endif
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <h4 class="font-display text-sm font-semibold">What this segment buys</h4>
            <p class="mb-2 text-[11px] text-ink-muted">Medicines bought by the most of these customers.</p>
            <x-portal.bar-list label="Top medicines in this segment" :rows="$d['medicines']->map(fn ($r) => [
                'label' => $r->name,
                'sub' => $r->prescription_required ? 'Rx' : null,
                'value' => (int) $r->buyers,
                'display' => $num($r->buyers).' '.Str::plural('buyer', (int) $r->buyers),
                'tip' => [$num($r->units).' units', $inr($r->revenue).' revenue'],
                'sheet' => ['type' => 'medicine', 'key' => $r->id, 'title' => $r->name],
            ])" empty="No purchases in this period." />
        </div>
        <div>
            <h4 class="font-display text-sm font-semibold">Where they are</h4>
            <p class="mb-2 text-[11px] text-ink-muted">Areas their orders come from.</p>
            <x-portal.bar-list label="Areas of this segment" :rows="$d['areas']->map(fn ($r) => [
                'label' => $r->pincode === 'Unknown' ? 'Not recorded' : $r->pincode,
                'sub' => $r->city,
                'value' => (int) $r->orders,
                'display' => $num($r->orders),
                'sheet' => ['type' => 'area', 'key' => $r->pincode, 'title' => ($r->pincode === 'Unknown' ? 'Pincode not recorded' : $r->pincode).($r->city ? ' · '.$r->city : '')],
            ])" empty="No orders in this period." />
        </div>
    </div>

    <div>
        <h4 class="mb-2 font-display text-sm font-semibold">Customers in this segment</h4>
        <div class="overflow-hidden rounded-xl border border-white/80 bg-white/60">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide">
                        <th class="px-4 py-2">Customer</th>
                        <th class="px-3 py-2">Mobile</th>
                        <th class="px-3 py-2 text-right">Orders</th>
                        <th class="px-3 py-2 text-right">Spend</th>
                        <th class="px-4 py-2 text-right">{{ $d['dimension'] === 'rx' ? 'On Rx' : 'In segment' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($members->take(50) as $m)
                        <tr class="cursor-pointer hover:bg-primary-50/40" @click="openSheet('customer', @js($m['key']), @js($m['name']))">
                            <td class="px-4 py-2">
                                <span class="font-medium">{{ $m['name'] }}</span>
                                @if ($m['type'] === 'walk-in')
                                    <span class="badge badge-plain badge-sage ml-1 align-middle">Walk-in</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 font-code text-xs">{{ $m['mobile'] }}</td>
                            <td class="px-3 py-2 text-right font-code text-xs">{{ $num($m['orders']) }}</td>
                            <td class="px-3 py-2 text-right font-code text-xs">{{ $inr($m['revenue']) }}</td>
                            <td class="px-4 py-2 text-right font-code text-xs">{{ $m['share'] !== null ? $m['share'].'%' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-ink-muted">No customers in this segment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->count() > 50)
            <p class="mt-2 text-xs text-ink-muted">Showing the top 50 by spend of {{ $num($members->count()) }} - download the list for everyone.</p>
        @endif
    </div>
</div>
