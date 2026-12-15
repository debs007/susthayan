{{--
    Calendar range filter for any GET filter form: two native date
    pickers plus quick ranges. Drop it inside the <form>; it submits as
    ?{prefix}from=YYYY-MM-DD&{prefix}to=YYYY-MM-DD, which App\Support\DateRange
    reads on the controller side. Use a prefix when a page has two
    independent filters (the orders page uses "po_" for its second tab).
--}}
@props(['prefix' => '', 'label' => 'Date range', 'from' => null, 'to' => null])

@php
    $fromName = $prefix.'from';
    $toName = $prefix.'to';
    // Only a real Y-m-d ever reaches the page - these are echoed into an
    // Alpine expression, so anything else is dropped rather than escaped.
    $validDate = fn ($value) => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    // Explicit values win (e.g. a report's own default period), else the query string.
    $from = $validDate($from ?? request()->query($fromName));
    $to = $validDate($to ?? request()->query($toName));

    $today = today();
    $presets = [
        'Today' => [$today, $today],
        'Yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
        'Last 7 days' => [$today->copy()->subDays(6), $today],
        'Last 30 days' => [$today->copy()->subDays(29), $today],
        'This month' => [$today->copy()->startOfMonth(), $today],
        'Last month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
        'Last 6 months' => [$today->copy()->subMonthsNoOverflow(5)->startOfMonth(), $today],
        'This year' => [$today->copy()->startOfYear(), $today],
    ];
    $presets = array_map(fn ($range) => [$range[0]->toDateString(), $range[1]->toDateString()], $presets);

    $pretty = fn (string $date) => rescue(fn () => \Carbon\Carbon::createFromFormat('Y-m-d', $date)->format('d M Y'), $date, false);

    $activePreset = collect($presets)->search(fn ($range) => $range[0] === $from && $range[1] === $to) ?: null;
    $summary = $activePreset
        ?? (($from || $to)
            ? ($from ? $pretty($from) : 'Start').' – '.($to ? $pretty($to) : 'Today')
            : 'Any time');
@endphp

<div
    x-data="{ from: '{{ $from }}', to: '{{ $to }}', open: false, apply(f, t) { this.from = f; this.to = t; this.open = false; this.$nextTick(() => this.$root.closest('form').requestSubmit()); } }"
    {{ $attributes->class(['relative']) }}
>
    <label class="mb-1 block text-xs font-medium text-ink-muted">{{ $label }}</label>
    <div class="flex items-center gap-1 rounded-xl border border-border bg-white/70 p-1 shadow-sm">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-primary-50 to-lime-100 text-primary-600" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M4 6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14H4V6Zm0 4h16M8 3v4m8-4v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <input type="date" name="{{ $fromName }}" x-model="from" :max="to || null" aria-label="From date" class="w-[8.6rem] rounded-lg border-0 bg-transparent px-2 py-1.5 text-sm focus:ring-0">
        <span class="text-xs text-ink-muted">→</span>
        <input type="date" name="{{ $toName }}" x-model="to" :min="from || null" aria-label="To date" class="w-[8.6rem] rounded-lg border-0 bg-transparent px-2 py-1.5 text-sm focus:ring-0">
        <button
            type="button"
            @click="open = !open"
            @click.outside="open = false"
            class="flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-primary-700 transition hover:bg-primary-50"
            :class="open && 'bg-primary-50'"
        >
            <span class="max-w-[9rem] truncate">{{ $summary }}</span>
            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 transition-transform" :class="open && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="glass glass-pop absolute left-0 z-30 mt-2 w-64 rounded-xl border p-2"
    >
        <p class="px-2 pb-1.5 pt-1 text-[10.5px] font-semibold uppercase tracking-[0.14em] text-ink-muted">Quick ranges</p>
        <div class="grid grid-cols-2 gap-1">
            @foreach ($presets as $presetLabel => [$presetFrom, $presetTo])
                <button
                    type="button"
                    @click="apply('{{ $presetFrom }}', '{{ $presetTo }}')"
                    class="rounded-lg px-2.5 py-2 text-left text-xs font-medium transition {{ $activePreset === $presetLabel ? 'bg-gradient-to-br from-primary-500 to-primary-700 text-white shadow' : 'text-ink hover:bg-primary-50' }}"
                >{{ $presetLabel }}</button>
            @endforeach
        </div>
        @if ($from || $to)
            <button type="button" @click="apply('', '')" class="mt-1 w-full rounded-lg px-2.5 py-2 text-left text-xs font-medium text-danger-600 transition hover:bg-danger-50">Clear dates</button>
        @endif
    </div>
</div>
