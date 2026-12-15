<div class="mx-auto max-w-3xl px-6 py-10">
    <div class="sf-glass relative flex items-center justify-between gap-4 overflow-hidden rounded-3xl border p-6">
        <span class="pointer-events-none absolute -right-10 -top-16 h-44 w-44 rounded-full bg-[radial-gradient(closest-side,rgb(195_236_122/0.5),transparent)]" aria-hidden="true"></span>
        <div class="relative flex items-center gap-4">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-mint via-leaf-500 to-forest font-display text-2xl font-semibold text-white shadow-lg shadow-forest/25">{{ \Illuminate\Support\Str::of(auth('web')->user()?->name ?? $name)->substr(0, 1)->upper() }}</span>
            <div>
                <span class="sf-eyebrow">Your account</span>
                <h1 class="mt-0.5 font-display text-2xl font-medium text-forest">Hi, {{ explode(' ', auth('web')->user()?->name ?? $name)[0] }}</h1>
            </div>
        </div>
        <button wire:click="logout" class="relative rounded-full border border-line px-4 py-2 text-sm font-semibold text-ink-soft hover:border-danger hover:text-danger">Log out</button>
    </div>

    {{-- Profile --}}
    <section class="mt-8 rounded-2xl border border-line bg-surface p-5">
        <h2 class="font-display text-lg font-medium text-ink">Profile</h2>
        <form wire:submit="updateProfile" class="mt-4 space-y-3">
            <div>
                <label class="mb-1 block text-xs text-ink-faint">Name</label>
                <input wire:model="name" type="text" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs text-ink-faint">Email</label>
                <input wire:model="email" type="email" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-xs text-ink-faint">Alternate mobile number</label>
                <input wire:model="alternateMobile" type="tel" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                @error('alternateMobile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded-full bg-brand px-5 py-2 text-sm font-medium text-white hover:bg-brand-hover">Save changes</button>
            @if ($profileMessage)
                <span class="sf-pop-in sf-chip sf-chip-green ml-3" wire:key="profile-msg-{{ md5($profileMessage) }}">{{ $profileMessage }}</span>
            @endif
        </form>
    </section>

    {{-- Addresses --}}
    <section class="mt-6 rounded-2xl border border-line bg-surface p-5">
        <h2 class="font-display text-lg font-medium text-ink">Saved Addresses</h2>

        <div class="sf-reveal mt-4 space-y-3">
            @forelse ($addresses as $address)
                <div class="flex items-start justify-between rounded-xl border border-line p-4 {{ $address->is_default ? 'sf-selected' : '' }}" wire:key="address-{{ $address->id }}" wire:transition>
                    <div>
                        <p class="text-sm font-medium text-ink">
                            {{ $address->label ?? 'Address' }}
                            @if ($address->is_default)
                                <span class="sf-chip sf-chip-solid ml-2 !py-0.5 !text-[11px]">Default</span>
                            @endif
                        </p>
                        <p class="mt-1 text-xs text-ink-soft">{{ $address->line1 }}, {{ $address->line2 }}, {{ $address->city }}, {{ $address->state }} - {{ $address->pincode }}</p>
                    </div>
                    <div class="flex shrink-0 gap-3">
                        @if (! $address->is_default)
                            <button wire:click="setDefaultAddress({{ $address->id }})" class="text-xs text-brand hover:underline">Set default</button>
                        @endif
                        <button wire:click="deleteAddress({{ $address->id }})" wire:confirm="Remove this address?" class="text-xs text-ink-faint hover:text-danger">Remove</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-ink-soft">No saved addresses yet.</p>
            @endforelse
        </div>

        @if ($showAddAddress)
            <form wire:submit="saveNewAddress" class="sf-pop-in mt-4 space-y-3 rounded-xl border border-line p-4">
                <input wire:model="line1" type="text" placeholder="Address line 1" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                @error('line1') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                <input wire:model="line2" type="text" placeholder="Address line 2 (optional)" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <input wire:model="city" type="text" placeholder="City" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                        @error('city') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input wire:model="state" type="text" placeholder="State" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                        @error('state') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>
                <input wire:model="pincode" type="text" placeholder="Pincode" class="w-full rounded-lg border border-line px-3 py-2 text-sm outline-none focus:border-brand">
                @error('pincode') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                <div class="flex gap-3">
                    <button type="submit" class="rounded-full bg-brand px-5 py-2 text-sm font-medium text-white hover:bg-brand-hover">Save address</button>
                    <button type="button" wire:click="$set('showAddAddress', false)" class="text-sm text-ink-soft hover:text-ink">Cancel</button>
                </div>
            </form>
        @else
            <button wire:click="$set('showAddAddress', true)" class="mt-4 text-sm font-medium text-brand hover:underline">+ Add a new address</button>
        @endif
    </section>

    {{-- Quick links --}}
    <section class="sf-reveal mt-6 grid grid-cols-2 gap-3">
        <a href="{{ route('storefront.orders') }}" wire:navigate class="group flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 text-sm font-semibold text-ink hover:border-brand">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-lime to-leaf-500 text-white shadow-md transition-transform duration-500 group-hover:-rotate-6 group-hover:scale-110">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            Your Orders
        </a>
        <a href="{{ route('storefront.health-records') }}" wire:navigate class="group flex items-center gap-3 rounded-2xl border border-line bg-surface p-4 text-sm font-semibold text-ink hover:border-brand">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-mint to-jade text-white shadow-md transition-transform duration-500 group-hover:-rotate-6 group-hover:scale-110">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            Health Records
        </a>
    </section>
</div>
