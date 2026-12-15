@props(['title', 'subtitle' => null, 'highlight' => null])

{{-- `highlight` marks one word/phrase of the title with the lime highlighter. --}}
<div {{ $attributes->class(['mb-6 flex flex-wrap items-end justify-between gap-4']) }}>
    <div>
        <h2 class="font-display text-2xl font-semibold tracking-tight">
            @if ($highlight && str_contains($title, $highlight))
                {{ Str::before($title, $highlight) }}<span class="hl">{{ $highlight }}</span>{{ Str::after($title, $highlight) }}
            @else
                {{ $title }}
            @endif
        </h2>
        @if ($subtitle)
            <p class="mt-1 text-sm text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
