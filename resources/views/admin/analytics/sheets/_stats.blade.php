{{-- Row of small figures at the top of a sheet: [['label' => ..., 'value' => ..., 'hint' => ...], ...] --}}
<div class="grid gap-3 {{ count($stats) >= 4 ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3' }}">
    @foreach ($stats as $stat)
        <div class="rounded-xl border border-white/80 bg-white/70 px-4 py-3 shadow-sm">
            <p class="text-[11px] font-medium text-ink-muted">{{ $stat['label'] }}</p>
            <p class="mt-0.5 font-display text-xl font-semibold tracking-tight">{{ $stat['value'] }}</p>
            @if (! empty($stat['hint']))
                <div class="mt-0.5 text-[11px] text-ink-muted">{{ $stat['hint'] }}</div>
            @endif
        </div>
    @endforeach
</div>
