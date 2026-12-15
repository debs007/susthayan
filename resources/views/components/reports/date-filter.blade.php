@props(['action', 'from', 'to', 'csvAction' => null])

<form method="GET" action="{{ $action }}" class="glass mb-6 flex flex-wrap items-end gap-3 rounded-xl border p-4">
    <x-portal.date-range label="Period" :from="$from" :to="$to" />
    <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">
        Apply
    </button>
    @if ($csvAction)
        <a
            href="{{ $csvAction }}&from={{ $from }}&to={{ $to }}"
            class="ml-auto inline-flex items-center gap-2 rounded-lg border border-border px-4 py-2 text-sm font-medium text-ink"
        >
            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Export CSV
        </a>
    @endif
</form>
