{{--
    Change against the previous period of the same length. The arrow
    carries the direction (and its colour), the figure and words stay in
    ink, so nothing depends on colour alone.
--}}
@props(['value', 'suffix' => 'vs previous period'])

@if ($value === null)
    <span {{ $attributes->class(['text-ink-muted']) }}>No sales in the previous period</span>
@elseif (abs($value) < 0.05)
    <span {{ $attributes->class(['text-ink-muted']) }}>No change {{ $suffix }}</span>
@else
    @php $up = $value >= 0; @endphp
    <span {{ $attributes->class(['inline-flex items-center gap-1']) }}>
        <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5 {{ $up ? 'text-success-600' : 'text-danger-600' }}" aria-hidden="true">
            <path d="{{ $up ? 'M12 19V5m-6 6 6-6 6 6' : 'M12 5v14m6-6-6 6-6-6' }}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="font-semibold text-ink">{{ $up ? 'Up' : 'Down' }} {{ rtrim(rtrim(number_format(abs($value), 1), '0'), '.') }}%</span>
        <span class="text-ink-muted">{{ $suffix }}</span>
    </span>
@endif
