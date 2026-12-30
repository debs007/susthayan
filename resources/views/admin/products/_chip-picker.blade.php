{{-- Multi-select with chips. Needs a surrounding x-data="chipPicker({...})" (see products/index). --}}
<div class="relative" @click.outside="open = false">
    <div class="flex min-h-[38px] flex-wrap items-center gap-1 rounded-lg border border-border bg-canvas-raised px-2 py-1 focus-within:border-primary-500" @click="$refs.input.focus()">
        <template x-for="chip in chosen" :key="chip.value">
            <span class="inline-flex items-center gap-1 rounded-md bg-primary-50 px-1.5 py-0.5 text-xs font-medium text-primary-700">
                <span x-text="chip.label" class="max-w-[9rem] truncate"></span>
                <button type="button" @click.stop="remove(chip.value)" class="text-primary-500 hover:text-primary-700" aria-label="Remove">&times;</button>
                <input type="hidden" :name="name" :value="chip.value">
            </span>
        </template>
        <input
            type="text" x-ref="input" x-model="query"
            @focus="open = true; search()" @input.debounce.250ms="open = true; search()"
            @keydown.enter.prevent="matches[0] && pick(matches[0])"
            @keydown.backspace="query === '' && chosen.length && chosen.pop()"
            :placeholder="chosen.length ? '' : @js($placeholder)"
            class="min-w-[6rem] flex-1 border-0 bg-transparent px-1 py-1 text-sm focus:outline-none focus:ring-0"
        >
    </div>
    <div x-show="open && matches.length" x-cloak class="glass glass-pop absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border py-1">
        <template x-for="option in matches" :key="option.value">
            <button type="button" @click="pick(option)" class="block w-full truncate px-3 py-1.5 text-left text-sm hover:bg-primary-50/70" x-text="option.label"></button>
        </template>
    </div>
</div>
