{{--
    Single-series revenue column chart (one emerald hue, no legend - the
    panel title names it). Bars cap at 24px with a 4px rounded top, square
    at the baseline; each column slot is the hover/focus target and carries
    its own tooltip, the peak is the only direct label, and a table view
    sits underneath so no value is hover-only.
--}}
@props(['series', 'empty' => 'No delivered orders in this period yet.'])

@php
    $buckets = $series['buckets'];
    $count = count($buckets);
    $max = $count ? max(array_column($buckets, 'value')) : 0;

    // Clean axis: a 1/2/2.5/5 x 10^n step, at most 4 intervals.
    $niceStep = function (float $raw): float {
        if ($raw <= 0) {
            return 250;
        }
        $exp = 10 ** floor(log10($raw));
        $f = $raw / $exp;

        return ($f <= 1 ? 1 : ($f <= 2 ? 2 : ($f <= 2.5 ? 2.5 : ($f <= 5 ? 5 : 10)))) * $exp;
    };
    $step = $niceStep($max / 4);
    $intervals = max((int) ceil($max / $step), 1);
    $axisMax = $step * $intervals;

    // One tick style per axis: in full under 10,000, Indian compact above.
    $tick = function (float $v) use ($axisMax): string {
        if ($axisMax < 10000) {
            return '₹'.number_format($v);
        }
        $trim = fn (float $n) => rtrim(rtrim(number_format($n, 1), '0'), '.');

        return match (true) {
            $v >= 1e7 => '₹'.$trim($v / 1e7).'Cr',
            $v >= 1e5 => '₹'.$trim($v / 1e5).'L',
            $v >= 1e3 => '₹'.$trim($v / 1e3).'K',
            default => '₹'.number_format($v),
        };
    };

    // The one direct label (the peak) keeps two decimals of the unit.
    $valueLabel = function (float $v): string {
        $trim = fn (float $n) => rtrim(rtrim(number_format($n, 2), '0'), '.');

        return match (true) {
            $v >= 1e7 => '₹'.$trim($v / 1e7).'Cr',
            $v >= 1e5 => '₹'.$trim($v / 1e5).'L',
            $v >= 1e4 => '₹'.$trim($v / 1e3).'K',
            default => '₹'.number_format($v),
        };
    };

    $peakIndex = $max > 0 ? array_search($max, array_column($buckets, 'value'), true) : null;
    $isDaily = $series['granularity'] === 'day';
    $labelEvery = $isDaily ? ($count > 20 ? 5 : ($count > 10 ? 2 : 1)) : ($count > 12 ? 3 : 1);
@endphp

<div>
    <div class="relative h-60 pl-14 pt-6" role="img" aria-label="Revenue per {{ $series['granularity'] }}, {{ $series['from']->format('d M Y') }} to {{ $series['to']->format('d M Y') }}">
        {{-- Y ticks --}}
        <div class="pointer-events-none absolute bottom-0 left-0 top-6 w-12">
            @for ($i = 0; $i <= $intervals; $i++)
                <span class="absolute right-0 translate-y-1/2 font-code text-[10.5px] text-ink-muted" style="bottom: {{ $i / $intervals * 100 }}%;">{{ $tick($step * $i) }}</span>
            @endfor
        </div>

        {{-- Hairline grid (baseline one step stronger) --}}
        <div class="pointer-events-none absolute bottom-0 left-14 right-0 top-6">
            @for ($i = 0; $i <= $intervals; $i++)
                <div class="absolute inset-x-0 border-t {{ $i === 0 ? 'border-primary-900/25' : 'border-primary-900/[0.07]' }}" style="bottom: {{ $i / $intervals * 100 }}%;"></div>
            @endfor
        </div>

        {{-- Columns --}}
        <div class="absolute bottom-0 left-14 right-0 top-6 flex items-end gap-[2px]">
            @foreach ($buckets as $index => $bucket)
                @php
                    $height = $bucket['value'] > 0 ? max($bucket['value'] / $axisMax * 100, 1.2) : 0;
                    $align = $index < 2 ? 'left-0' : ($index >= $count - 2 ? 'right-0' : 'left-1/2 -translate-x-1/2');
                @endphp
                <div
                    class="group relative flex h-full min-w-0 flex-1 cursor-default items-end justify-center rounded-md outline-none focus-visible:bg-primary-50/70"
                    tabindex="0"
                    aria-label="{{ $bucket['full'] }}: ₹{{ number_format($bucket['value'], 2) }} from {{ $bucket['orders'] }} {{ Str::plural('order', $bucket['orders']) }}{{ $bucket['partial'] ? ' (so far)' : '' }}"
                >
                    <span class="absolute inset-x-0 bottom-0 top-0 rounded-md transition group-hover:bg-primary-900/[0.04]" aria-hidden="true"></span>
                    @if ($height > 0)
                        <span
                            class="revenue-bar relative block w-full max-w-[24px] rounded-t-[4px] bg-primary-500 transition group-hover:brightness-110 group-focus-visible:brightness-110"
                            style="height: {{ $height }}%; animation-delay: {{ min($index * 25, 500) }}ms;"
                        ></span>
                    @endif
                    @if ($index === $peakIndex && $height > 0)
                        <span class="pointer-events-none absolute left-1/2 -translate-x-1/2 whitespace-nowrap font-code text-[10.5px] font-semibold text-ink transition group-hover:opacity-0 group-focus-visible:opacity-0" style="bottom: calc({{ $height }}% + 4px);">{{ $valueLabel($bucket['value']) }}</span>
                    @endif

                    {{-- Tooltip: value leads, label follows --}}
                    <span
                        class="pointer-events-none absolute z-20 hidden whitespace-nowrap rounded-lg border border-white/80 bg-white/95 px-3 py-2 text-left shadow-lg shadow-primary-900/15 backdrop-blur group-hover:block group-focus-visible:block {{ $align }}"
                        style="bottom: calc({{ $height }}% + 10px);"
                    >
                        <span class="flex items-center gap-2">
                            <span class="h-0.5 w-3 rounded-full bg-primary-500" aria-hidden="true"></span>
                            <span class="font-display text-sm font-semibold text-ink">₹{{ number_format($bucket['value'], 2) }}</span>
                        </span>
                        <span class="mt-0.5 block text-[11px] text-ink-muted">{{ $bucket['full'] }}{{ $bucket['partial'] ? ' · so far' : '' }}</span>
                        <span class="block text-[11px] text-ink-muted">{{ $bucket['orders'] }} {{ Str::plural('order', $bucket['orders']) }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- X labels --}}
    <div class="ml-14 mt-2 flex gap-[2px]">
        @foreach ($buckets as $index => $bucket)
            <div class="min-w-0 flex-1 text-center">
                @if ($index % $labelEvery === 0 || $index === $count - 1)
                    <span class="block truncate text-[10.5px] text-ink-muted">{{ $bucket['label'] }}</span>
                    @if (! $isDaily && $bucket['partial'])
                        <span class="block truncate text-[9.5px] text-ink-muted/80">so far</span>
                    @endif
                @endif
            </div>
        @endforeach
    </div>

    @if ($max <= 0)
        <p class="mt-3 text-center text-sm text-ink-muted">{{ $empty }}</p>
    @endif

    <details class="group/table mt-4">
        <summary class="inline-flex cursor-pointer select-none items-center gap-1.5 text-xs font-semibold text-primary-600 hover:text-primary-700">
            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 transition-transform group-open/table:rotate-90"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            View as table
        </summary>
        <div class="mt-3 max-h-64 overflow-y-auto rounded-lg border border-border">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide">
                        <th class="px-4 py-2 font-medium">{{ $isDaily ? 'Day' : 'Month' }}</th>
                        <th class="px-4 py-2 text-right font-medium">Orders</th>
                        <th class="px-4 py-2 text-right font-medium">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($buckets as $bucket)
                        <tr>
                            <td class="px-4 py-1.5 text-xs">{{ $bucket['full'] }}{{ $bucket['partial'] ? ' (so far)' : '' }}</td>
                            <td class="px-4 py-1.5 text-right font-code text-xs">{{ $bucket['orders'] }}</td>
                            <td class="px-4 py-1.5 text-right font-code text-xs">₹{{ number_format($bucket['value'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
