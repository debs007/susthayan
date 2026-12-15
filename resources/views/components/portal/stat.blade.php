@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'emerald', 'href' => null])

@php
    $tones = [
        'emerald' => ['from-primary-400 to-primary-600', 'bg-primary-400/25'],
        'mint' => ['from-mint-400 to-mint-600', 'bg-mint-400/25'],
        'lime' => ['from-lime-300 to-lime-600', 'bg-lime-300/35'],
        'forest' => ['from-primary-600 to-forest-900', 'bg-primary-600/20'],
        'amber' => ['from-honey-100 to-honey-500', 'bg-honey-500/20'],
    ];
    [$chip, $glow] = $tones[$tone] ?? $tones['emerald'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['card-lift relative block overflow-hidden rounded-xl border border-border bg-canvas-raised p-5']) }}>
    <span class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full blur-2xl {{ $glow }}" aria-hidden="true"></span>
    <div class="relative flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-muted">{{ $label }}</p>
        @if ($icon)
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-br {{ $chip }} text-white shadow-md shadow-primary-900/15">
                <svg viewBox="0 0 24 24" fill="none" class="h-[18px] w-[18px]" aria-hidden="true"><path d="{{ $icon }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        @endif
    </div>
    <p class="relative mt-2 font-display text-3xl font-semibold tracking-tight">{{ $value }}</p>
    @if ($hint || $slot->isNotEmpty())
        <div class="relative mt-1.5 text-xs text-ink-muted">{{ $hint }}{{ $slot }}</div>
    @endif
</{{ $tag }}>
