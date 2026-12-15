{{--
    Ranked horizontal bar list - one emerald hue, sized against the top
    row, square at the baseline with a 4px rounded data end. Each row is
    labelled with its own value (it doubles as the table view) and hover/
    focus shows the extra figures in `tip`. A row with `sheet` opens that
    drill-down sheet (needs openSheet() from the page's x-data).

        <x-portal.bar-list label="Top medicines by units" :rows="[
            ['label' => 'Paracetamol', 'value' => 120, 'display' => '120', 'sub' => 'Pain relief',
             'tip' => ['₹3,600 revenue', '48 orders'], 'sheet' => ['type' => 'medicine', 'key' => 5]],
        ]" />
--}}
@props(['rows', 'label', 'empty' => 'Nothing to show for these filters.', 'ranked' => true])

@php
    $rows = collect($rows)->values();
    $max = (float) ($rows->max('value') ?: 0);
@endphp

@if ($rows->isEmpty() || $max <= 0)
    <p {{ $attributes->class(['rounded-lg border border-dashed border-border px-4 py-8 text-center text-sm text-ink-muted']) }}>{{ $empty }}</p>
@else
    <ul {{ $attributes->class(['list-rise space-y-0.5']) }} aria-label="{{ $label }}">
        @foreach ($rows as $i => $row)
            @php
                $width = $row['value'] > 0 ? max($row['value'] / $max * 100, 1.5) : 0;
                $sheet = $row['sheet'] ?? null;
                $tips = array_filter((array) ($row['tip'] ?? []));
            @endphp
            <li class="group relative">
                @if ($sheet)
                    <button
                        type="button"
                        @click="openSheet(@js($sheet['type']), @js((string) $sheet['key']), @js($sheet['title'] ?? $row['label']))"
                        class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1.5 rounded-lg px-2.5 py-2 text-left outline-none transition hover:bg-primary-900/[0.04] focus-visible:bg-primary-50/80"
                        aria-label="{{ $row['label'] }}: {{ $row['display'] }}{{ $tips ? ', '.implode(', ', $tips) : '' }}. Open details."
                    >
                @else
                    <div
                        tabindex="0"
                        class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-1.5 rounded-lg px-2.5 py-2 outline-none transition hover:bg-primary-900/[0.04] focus-visible:bg-primary-50/80"
                        aria-label="{{ $row['label'] }}: {{ $row['display'] }}{{ $tips ? ', '.implode(', ', $tips) : '' }}"
                    >
                @endif
                    <span class="flex min-w-0 items-baseline gap-2 text-sm text-ink">
                        @if ($ranked)
                            <span class="w-5 flex-shrink-0 text-right font-code text-[11px] text-ink-muted">{{ $i + 1 }}</span>
                        @endif
                        <span class="truncate font-medium">{{ $row['label'] }}</span>
                        @if (! empty($row['sub']))
                            <span class="hidden truncate text-xs text-ink-muted sm:inline">{{ $row['sub'] }}</span>
                        @endif
                    </span>
                    <span class="flex items-center gap-1.5 font-code text-xs font-semibold text-ink">
                        {{ $row['display'] }}
                        @if ($sheet)
                            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 text-ink-muted transition group-hover:translate-x-0.5 group-hover:text-primary-600" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endif
                    </span>
                    <span class="col-span-2 block h-2.5 overflow-hidden rounded-r-[4px] bg-primary-900/[0.05] {{ $ranked ? 'ml-7' : '' }}" aria-hidden="true">
                        <span class="bar-grow-x block h-full rounded-r-[4px] bg-primary-500 transition group-hover:brightness-110" style="width: {{ $width }}%; animation-delay: {{ min($i * 30, 300) }}ms;"></span>
                    </span>
                @if ($sheet)
                    </button>
                @else
                    </div>
                @endif

                @if ($tips)
                    <span class="pointer-events-none absolute right-2 top-full z-20 -mt-1 hidden whitespace-nowrap rounded-lg border border-white/80 bg-white/95 px-3 py-2 text-left shadow-lg shadow-primary-900/15 backdrop-blur group-hover:block group-focus-within:block">
                        <span class="flex items-center gap-2">
                            <span class="h-0.5 w-3 rounded-full bg-primary-500" aria-hidden="true"></span>
                            <span class="font-display text-sm font-semibold text-ink">{{ $row['display'] }}</span>
                        </span>
                        @foreach ($tips as $tip)
                            <span class="mt-0.5 block text-[11px] text-ink-muted">{{ $tip }}</span>
                        @endforeach
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
@endif
