{{--
    Dashboard revenue: last 6 months / last month / a custom calendar
    range, switched in place. The range control sits above everything it
    scopes, so the figures and the chart in a tab always describe the same
    slice. "Custom" is a GET round-trip (it needs new numbers); the other
    two are pre-computed and switch instantly.
--}}
@props(['six', 'last', 'custom' => null, 'active' => 'six', 'action', 'scope' => null])

@php
    $panels = [
        'six' => ['series' => $six, 'caption' => 'Monthly, '.$six['from']->format('M Y').' – '.$six['to']->format('M Y')],
        'last' => ['series' => $last, 'caption' => 'Daily, '.$last['from']->format('F Y')],
        'custom' => ['series' => $custom, 'caption' => $custom ? ($custom['granularity'] === 'day' ? 'Daily' : 'Monthly').', '.$custom['from']->format('d M Y').' – '.$custom['to']->format('d M Y') : null],
    ];
    $inr = fn (float $v) => '₹'.number_format($v, 0);
@endphp

<section x-data="{ rev: '{{ $active }}' }" {{ $attributes->class(['rounded-xl border border-border bg-canvas-raised p-5 sm:p-6']) }}>
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="font-display text-lg font-semibold"><span class="hl">Revenue</span></h2>
            <p class="mt-0.5 text-xs text-ink-muted">Delivered and picked-up orders, by delivery date{{ $scope ? ' · '.$scope : '' }}.</p>
        </div>
        <x-portal.tabs
            class="w-full max-w-sm"
            model="rev"
            param="revenue"
            :active="$active"
            :tabs="['six' => ['label' => '6 months'], 'last' => ['label' => 'Last month'], 'custom' => ['label' => 'Custom']]"
        />
    </div>

    @foreach ($panels as $key => $panel)
        <div
            x-show="rev === '{{ $key }}'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            @if ($active !== $key) style="display: none" @endif
            class="mt-5"
        >
            @if ($key === 'custom')
                <form method="GET" action="{{ $action }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-white/80 bg-white/50 p-3">
                    <input type="hidden" name="revenue" value="custom">
                    <x-portal.date-range prefix="rev_" label="Revenue between" :from="$custom ? $custom['from']->toDateString() : null" :to="$custom ? $custom['to']->toDateString() : null" />
                    <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Show revenue</button>
                    <p class="mb-2 text-xs text-ink-muted">Up to {{ \App\Services\Reporting\RevenueSeries::MAX_DAILY_DAYS }} days shows each day; longer ranges show each month.</p>
                </form>
            @endif

            @if ($series = $panel['series'])
                @php
                    $change = $series['changePercent'];
                @endphp
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="rounded-xl bg-gradient-to-br from-primary-500 to-primary-700 p-4 text-white shadow-lg shadow-primary-900/20">
                        <p class="text-xs font-medium text-white/75">Total revenue</p>
                        <p class="mt-1 font-display text-2xl font-semibold tracking-tight">{{ $inr($series['total']) }}</p>
                        <p class="mt-0.5 text-[11px] text-white/70">{{ $panel['caption'] }}</p>
                    </div>
                    <div class="rounded-xl border border-white/80 bg-white/55 p-4">
                        <p class="text-xs font-medium text-ink-muted">Orders delivered</p>
                        <p class="mt-1 font-display text-2xl font-semibold tracking-tight">{{ number_format($series['orders']) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/80 bg-white/55 p-4">
                        <p class="text-xs font-medium text-ink-muted">Average order</p>
                        <p class="mt-1 font-display text-2xl font-semibold tracking-tight">{{ $inr($series['average']) }}</p>
                    </div>
                    <div class="rounded-xl border border-white/80 bg-white/55 p-4">
                        <p class="text-xs font-medium text-ink-muted">vs previous period</p>
                        @if ($change === null)
                            <p class="mt-1 font-display text-2xl font-semibold tracking-tight text-ink-muted">—</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">No revenue before this period</p>
                        @else
                            <p class="mt-1 flex items-center gap-1.5 font-display text-2xl font-semibold tracking-tight {{ $change >= 0 ? 'text-success-600' : 'text-danger-600' }}">
                                <span aria-hidden="true">{{ $change >= 0 ? '↑' : '↓' }}</span>{{ abs($change) }}%
                                <span class="sr-only">{{ $change >= 0 ? 'up' : 'down' }}</span>
                            </p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $inr($series['previousTotal']) }} the period before</p>
                        @endif
                    </div>
                </div>

                <div class="mt-6">
                    <x-portal.revenue-chart :series="$series" />
                </div>
            @else
                <div class="rounded-xl border border-dashed border-primary-200 bg-white/40 px-6 py-12 text-center">
                    <p class="font-display font-semibold">Pick any calendar range</p>
                    <p class="mt-1 text-sm text-ink-muted">Choose dates above or a quick range to see revenue for exactly that period.</p>
                </div>
            @endif
        </div>
    @endforeach
</section>
