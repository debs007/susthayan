{{-- Discount on one medicine, bound to a Livewire "lines" entry: a value and whether it's % or rupees off the line. --}}
@props(['index'])

<span class="inline-flex items-center gap-1.5">
    <label for="discount-{{ $index }}" class="text-xs text-ink-muted">Discount</label>
    <span class="inline-flex overflow-hidden rounded-lg border border-border bg-canvas-raised focus-within:border-primary-500">
        <input
            id="discount-{{ $index }}"
            type="number" min="0" step="0.01" inputmode="decimal" placeholder="0"
            wire:model.live.debounce.400ms="lines.{{ $index }}.discount_value"
            class="w-16 border-0 bg-transparent px-2 py-1 text-right text-xs focus:outline-none"
        >
        <select wire:model.live="lines.{{ $index }}.discount_type" aria-label="Discount type" class="border-0 border-l border-border bg-transparent px-1.5 py-1 text-xs focus:outline-none">
            <option value="percent">%</option>
            <option value="amount">₹</option>
        </select>
    </span>
</span>
