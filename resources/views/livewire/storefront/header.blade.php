@php
    $links = [
        ['label' => 'Home', 'route' => 'storefront.home', 'match' => ['storefront.home']],
        ['label' => 'Medicine', 'route' => 'storefront.categories', 'match' => ['storefront.categories', 'storefront.products.*']],
        ['label' => 'Lab Tests', 'route' => 'storefront.lab-tests', 'match' => ['storefront.lab-tests']],
        ['label' => 'Doctors', 'route' => 'storefront.appointments', 'match' => ['storefront.appointments']],
        ['label' => 'Offers', 'route' => 'storefront.offers', 'match' => ['storefront.offers', 'storefront.offers.*']],
    ];
    $isActive = fn (array $patterns) => $activeRoute && \Illuminate\Support\Str::is($patterns, $activeRoute);
    $user = auth('web')->user();
@endphp

<header class="sticky top-0 z-40 px-3 pt-3 sm:px-5" x-data="{ mobileSearchOpen: false, menuOpen: false }" @keydown.escape.window="menuOpen = false; mobileSearchOpen = false">
    <div class="sf-glass mx-auto flex max-w-7xl items-center gap-4 rounded-2xl border px-4 py-3 sm:px-5 lg:gap-6">
        <a href="{{ route('storefront.home') }}" class="group flex shrink-0 items-center gap-2.5" wire:navigate>
            <span class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-lime via-leaf-500 to-forest shadow-lg shadow-forest/25 transition-transform duration-500 group-hover:rotate-[8deg] group-hover:scale-105">
                <svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 3.5c4.8 2.6 7 6.3 6.5 10.3-.4 3.4-3 6-6.5 6.7-3.5-.7-6.1-3.3-6.5-6.7-.5-4 1.7-7.7 6.5-10.3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                    <path d="M12 9v7M8.5 12.5h7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" />
                </svg>
            </span>
            <span class="font-display text-xl font-semibold tracking-tight text-forest sm:text-2xl">Susthayan</span>
        </a>

        {{-- Desktop nav: a frosted pill glides to whichever link is hovered,
             and rests on the current page's link. --}}
        <nav
            class="relative hidden items-center lg:flex"
            x-data="{
                pill: { left: 0, width: 0, visible: false },
                rest() {
                    const active = this.$refs.links.querySelector('[aria-current=page]');
                    active ? this.moveTo(active) : (this.pill.visible = false);
                },
                moveTo(el) {
                    this.pill = { left: el.offsetLeft, width: el.offsetWidth, visible: true };
                },
            }"
            x-init="$nextTick(() => rest())"
            @mouseleave="rest()"
        >
            <span
                class="pointer-events-none absolute top-1/2 h-9 -translate-y-1/2 rounded-full bg-gradient-to-br from-white to-leaf-50 shadow-[0_8px_20px_-10px_rgb(15_86_64/0.55),inset_0_1px_0_#fff] ring-1 ring-leaf-200/70 transition-all duration-500 ease-[cubic-bezier(0.34,1.4,0.64,1)]"
                :style="`left: ${pill.left}px; width: ${pill.width}px; opacity: ${pill.visible ? 1 : 0}`"
                style="opacity: 0"
                aria-hidden="true"
            ></span>
            <div class="relative flex items-center gap-1" x-ref="links">
                @foreach ($links as $link)
                    <a
                        href="{{ route($link['route']) }}"
                        wire:navigate
                        @mouseenter="moveTo($el)"
                        @if ($isActive($link['match'])) aria-current="page" @endif
                        class="relative rounded-full px-4 py-2 text-sm font-semibold transition-colors duration-300 {{ $isActive($link['match']) ? 'text-forest' : 'text-ink-soft hover:text-forest' }}"
                    >{{ $link['label'] }}</a>
                @endforeach
            </div>
        </nav>

        <form wire:submit="submitSearch" class="ml-auto hidden max-w-md flex-1 md:flex">
            <div class="group flex w-full items-center gap-2 rounded-full border border-white/90 bg-white/60 py-1.5 pl-4 pr-1.5 shadow-inner shadow-forest/5 transition focus-within:border-leaf-300 focus-within:bg-white focus-within:shadow-[0_0_0_4px_rgb(42_154_108/0.14),0_10px_30px_-14px_rgb(10_74_56/0.4)]">
                <svg class="h-4 w-4 shrink-0 text-ink-faint transition-colors group-focus-within:text-brand" viewBox="0 0 20 20" fill="none">
                    <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6" />
                    <path d="M14 14L17.5 17.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                </svg>
                <input
                    wire:model="search"
                    type="text"
                    placeholder="Search medicines, health products..."
                    class="w-full !bg-transparent text-sm outline-none !shadow-none placeholder:text-ink-faint"
                >
                <button type="submit" class="shrink-0 rounded-full bg-brand px-4 py-1.5 text-xs font-semibold text-white">
                    Search
                </button>
            </div>
        </form>

        <div class="ml-auto flex items-center gap-1.5 sm:gap-2 md:ml-0">
            {{-- Mobile: search icon reveals an inline input below the bar --}}
            <button @click="mobileSearchOpen = ! mobileSearchOpen; menuOpen = false" class="sf-press flex h-10 w-10 items-center justify-center rounded-xl text-ink-soft transition hover:bg-white/70 hover:text-brand md:hidden" aria-label="Search">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none">
                    <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6" />
                    <path d="M14 14L17.5 17.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                </svg>
            </button>

            <a href="{{ route('storefront.cart') }}" class="sf-press group relative flex h-10 w-10 items-center justify-center rounded-xl text-ink-soft transition hover:bg-white/70 hover:text-brand" aria-label="Cart ({{ $this->cartCount }} items)" wire:navigate>
                <svg class="h-[22px] w-[22px] transition-transform duration-500 group-hover:-rotate-6" viewBox="0 0 24 24" fill="none">
                    <path d="M3 4h2l2.4 12.2a2 2 0 0 0 2 1.6h7.2a2 2 0 0 0 2-1.6L20 8H6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="9.5" cy="20" r="1.3" fill="currentColor" />
                    <circle cx="17" cy="20" r="1.3" fill="currentColor" />
                </svg>
                @if ($this->cartCount > 0)
                    {{-- Re-keyed on every new count, so it "pinches" each time an item is added or removed. --}}
                    <span
                        wire:key="cart-count-{{ $this->cartCount }}"
                        class="sf-pinch absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-gradient-to-br from-lime to-leaf-500 px-1 text-[10px] font-bold text-forest shadow-md shadow-forest/30 ring-2 ring-white"
                    >{{ $this->cartCount > 99 ? '99+' : $this->cartCount }}</span>
                @endif
            </a>

            @if ($user)
                <a href="{{ route('storefront.account') }}" class="sf-press hidden items-center gap-2 rounded-full border border-white/90 bg-white/60 py-1 pl-1 pr-3.5 text-sm font-semibold text-ink transition hover:bg-white sm:flex" wire:navigate>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-mint via-leaf-400 to-brand font-display text-sm font-semibold text-white">{{ \Illuminate\Support\Str::of($user->name)->substr(0, 1)->upper() }}</span>
                    {{ explode(' ', $user->name)[0] }}
                </a>
            @else
                <a href="{{ route('storefront.login') }}" class="hidden rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white sm:inline-flex" wire:navigate>
                    Log in
                </a>
            @endif

            {{-- Mobile menu --}}
            <div class="relative lg:hidden">
                <button @click="menuOpen = ! menuOpen; mobileSearchOpen = false" class="sf-press flex h-10 w-10 items-center justify-center rounded-xl text-ink-soft transition hover:bg-white/70 hover:text-brand" :aria-expanded="menuOpen.toString()" aria-label="Menu">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none">
                        <path :d="menuOpen ? 'M6 6l12 12M18 6 6 18' : 'M4 7h16M4 12h16M4 17h10'" d="M4 7h16M4 12h16M4 17h10" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
                <div
                    x-show="menuOpen"
                    x-cloak
                    @click.outside="menuOpen = false"
                    x-transition:enter="transition duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
                    x-transition:enter-start="opacity-0 scale-75 -translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition duration-150 ease-in"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-90"
                    class="sf-pop-surface absolute right-0 top-12 w-60 origin-top-right rounded-2xl p-2"
                >
                    <div class="space-y-0.5">
                        @foreach ($links as $link)
                            <a
                                href="{{ route($link['route']) }}"
                                wire:navigate
                                class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ $isActive($link['match']) ? 'bg-gradient-to-r from-leaf-100 to-leaf-50 text-forest' : 'text-ink hover:bg-leaf-50' }}"
                            >
                                {{ $link['label'] }}
                                @if ($isActive($link['match']))
                                    <span class="h-1.5 w-1.5 rounded-full bg-leaf-500"></span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                    <div class="mt-2 border-t border-line pt-2">
                        @if ($user)
                            <a href="{{ route('storefront.account') }}" wire:navigate class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-ink hover:bg-leaf-50">Your account</a>
                            <a href="{{ route('storefront.orders') }}" wire:navigate class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-ink hover:bg-leaf-50">Your orders</a>
                        @else
                            <a href="{{ route('storefront.login') }}" wire:navigate class="block rounded-full bg-brand px-4 py-2.5 text-center text-sm font-semibold text-white">Log in</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mobile search --}}
    <div
        x-show="mobileSearchOpen"
        x-cloak
        x-transition:enter="transition duration-300 ease-out"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="mx-auto mt-2 max-w-7xl md:hidden"
    >
        <form wire:submit="submitSearch" class="sf-pop-surface flex items-center gap-2 rounded-full py-1.5 pl-4 pr-1.5">
            <svg class="h-4 w-4 shrink-0 text-ink-faint" viewBox="0 0 20 20" fill="none">
                <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6" />
                <path d="M14 14L17.5 17.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            </svg>
            <input
                wire:model="search"
                type="text"
                placeholder="Search medicines, health products..."
                class="w-full !bg-transparent text-sm outline-none !shadow-none placeholder:text-ink-faint"
                autofocus
            >
            <button type="submit" class="shrink-0 rounded-full bg-brand px-4 py-1.5 text-xs font-semibold text-white">Go</button>
        </form>
    </div>
</header>
