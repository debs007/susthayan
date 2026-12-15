{{--
    Multi-pincode chip input for a franchise's delivery area. Posts
    service_pincodes[] plus a service_pincodes_submitted marker, so an
    edit that removes every chip still clears the list server-side.
--}}
@props(['pincodes' => [], 'storePincodeField' => 'pincode'])

@php
    $initial = old('service_pincodes', $pincodes);
    if (is_string($initial)) {
        $initial = preg_split('/[\s,]+/', $initial, -1, PREG_SPLIT_NO_EMPTY);
    }
    $initial = array_values(array_unique(array_filter(array_map(
        fn ($pin) => is_scalar($pin) ? trim((string) $pin) : '',
        (array) $initial
    ))));
    $error = $errors->first('service_pincodes.*') ?: $errors->first('service_pincodes');
@endphp

<div
    x-data="{
        pins: @js($initial),
        draft: '',
        notice: '',
        addMany(raw) {
            const found = String(raw).split(/[^0-9]+/).filter(Boolean);
            let skipped = 0;
            found.forEach((pin) => {
                if (! /^[0-9]{6}$/.test(pin)) { skipped++; return; }
                if (! this.pins.includes(pin)) this.pins.push(pin);
            });
            this.notice = skipped ? skipped + ' entr' + (skipped === 1 ? 'y' : 'ies') + ' skipped - a pincode is exactly 6 digits.' : '';
            this.draft = '';
        },
        remove(pin) { this.pins = this.pins.filter((p) => p !== pin); },
        backspace() { if (this.draft === '' && this.pins.length) this.pins.pop(); },
    }"
    {{ $attributes }}
>
    <input type="hidden" name="service_pincodes_submitted" value="1">
    <template x-for="pin in pins" :key="pin">
        <input type="hidden" name="service_pincodes[]" :value="pin">
    </template>

    <div class="flex items-center justify-between gap-3">
        <label for="service-pincode-draft" class="block text-sm font-medium text-ink">Delivery pincodes</label>
        <span class="count-badge count-badge-muted" x-text="pins.length">{{ count($initial) }}</span>
    </div>

    <div
        class="mt-1.5 flex min-h-[3rem] flex-wrap items-center gap-1.5 rounded-xl border bg-white/80 p-2 transition focus-within:border-primary-400 focus-within:bg-white focus-within:shadow-[0_0_0_4px_rgb(15_145_99_/_0.14)] {{ $error ? 'border-danger-500' : 'border-border' }}"
        @click="$refs.draft.focus()"
    >
        <template x-for="pin in pins" :key="pin">
            <span
                class="inline-flex items-center gap-1 rounded-lg bg-gradient-to-br from-primary-50 to-lime-100 py-1 pl-2.5 pr-1 font-code text-xs font-medium text-primary-700 ring-1 ring-primary-100"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-90"
                x-transition:enter-end="opacity-100 scale-100"
            >
                <span x-text="pin"></span>
                <button type="button" @click.stop="remove(pin)" class="rounded-md p-0.5 text-primary-600 transition hover:bg-white hover:text-danger-600" :aria-label="'Remove ' + pin">
                    <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
                </button>
            </span>
        </template>
        <input
            id="service-pincode-draft"
            x-ref="draft"
            x-model="draft"
            type="text"
            inputmode="numeric"
            autocomplete="off"
            placeholder="Type a pincode, press Enter"
            class="min-w-[12rem] flex-1 border-0 !bg-transparent px-1.5 py-1 text-sm !shadow-none focus:ring-0"
            @keydown.enter.prevent="addMany(draft)"
            @keydown.comma.prevent="addMany(draft)"
            @keydown.space.prevent="addMany(draft)"
            @keydown.backspace="backspace()"
            @blur="draft && addMany(draft)"
            @paste.prevent="addMany($event.clipboardData.getData('text'))"
        >
    </div>

    <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-ink-muted">
            Paid orders delivering to these pincodes are assigned to this franchise automatically. Paste a list to add many at once. A pincode can belong to only one franchise.
        </p>
        <button
            type="button"
            class="text-xs font-semibold text-primary-600 hover:text-primary-700"
            @click="addMany(document.querySelector('[name={{ $storePincodeField }}]')?.value || '')"
        >+ Add store's own pincode</button>
    </div>
    <p x-show="notice" x-text="notice" x-cloak class="mt-1 text-xs text-honey-600"></p>
    @if ($error)
        <p class="mt-1 text-xs text-danger-600">{{ $error }}</p>
    @endif
</div>
