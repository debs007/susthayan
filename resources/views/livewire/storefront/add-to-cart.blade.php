<div>
    @if ($added)
        {{-- Pops in with a drawn check --}}
        <span class="sf-pop-in flex items-center justify-center gap-1.5 rounded-full bg-gradient-to-r from-leaf-100 via-mint/60 to-leaf-100 px-4 py-2 text-sm font-semibold text-forest ring-1 ring-leaf-200">
            <svg class="sf-check h-4 w-4" viewBox="0 0 20 20" fill="none"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" /></svg>
            Added
        </span>
    @else
        <button
            wire:click="add"
            @disabled(! $inStock)
            wire:loading.attr="disabled"
            wire:target="add"
            class="flex w-full items-center justify-center gap-2 rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white disabled:bg-ink-faint"
        >
            <span wire:loading.remove wire:target="add" class="flex items-center gap-1.5">
                @if ($inStock)
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" /></svg>
                @endif
                {{ $inStock ? 'Add to Cart' : 'Out of Stock' }}
            </span>
            <span wire:loading.flex wire:target="add" class="items-center gap-2">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                Adding&hellip;
            </span>
        </button>
    @endif
</div>
