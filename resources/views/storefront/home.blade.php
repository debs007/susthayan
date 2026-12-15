<x-layouts.storefront title="Susthayan - Your Health, Our Priority">
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        {{-- Soft, translucent decorative background - hand-drawn leaf and capsule shapes,
             brand green at very low opacity so the text and carousel on top stay fully legible. --}}
        <svg class="pointer-events-none absolute inset-0 h-full w-full text-brand" viewBox="0 0 1200 500" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true">
            <g opacity="0.07" fill="currentColor">
                <path d="M120 60c60-30 130-10 150 45s-20 115-80 130-125-15-135-70 5-75 65-105Z" />
                <path d="M950 40c-10 60-70 95-125 85s-95-70-75-125 85-80 135-55 75 35 65 95Z" />
                <path d="M60 380c40-45 110-50 145-10s15 105-30 140-110 25-140-15 -15-75 25-115Z" />
                <path d="M1080 320c-35 40-100 40-130 0s-10-100 35-130 100-20 125 20 5 70-30 110Z" />
            </g>
            <g opacity="0.06" stroke="currentColor" stroke-width="10" stroke-linecap="round">
                <rect x="230" y="220" width="120" height="46" rx="23" transform="rotate(-25 290 243)" />
                <line x1="270" y1="205" x2="310" y2="281" transform="rotate(-25 290 243)" />
                <rect x="820" y="140" width="100" height="40" rx="20" transform="rotate(18 870 160)" />
                <line x1="855" y1="128" x2="885" y2="192" transform="rotate(18 870 160)" />
                <rect x="700" y="380" width="110" height="42" rx="21" transform="rotate(-12 755 401)" />
                <line x1="740" y1="365" x2="770" y2="437" transform="rotate(-12 755 401)" />
            </g>
        </svg>

        <div class="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-10 px-6 py-16 lg:grid-cols-2 lg:py-24">
            <div class="{{ $banners->isEmpty() ? 'lg:col-span-2 lg:mx-auto lg:max-w-2xl lg:text-center' : '' }}">
                {{-- Auto-detected delivery location - browser geolocation + a free reverse-geocoding
                     lookup, no server round-trip or API key needed for this. --}}
                <div
                    x-data="{
                        line: null,
                        init() {
                            if (! navigator.geolocation) { return }
                            navigator.geolocation.getCurrentPosition(
                                (pos) => {
                                    fetch(`https://nominatim.openstreetmap.org/reverse?lat=${pos.coords.latitude}&lon=${pos.coords.longitude}&format=json`)
                                        .then((r) => r.json())
                                        .then((data) => {
                                            const a = data.address || {};
                                            const area = a.suburb || a.neighbourhood || a.village || a.town || a.city_district || '';
                                            const city = a.city || a.town || a.state_district || '';
                                            const parts = [area, city, a.postcode].filter(Boolean);
                                            if (parts.length) { this.line = parts.join(', '); }
                                        })
                                        .catch(() => {});
                                },
                                () => {},
                                { timeout: 8000 }
                            );
                        },
                    }"
                    x-show="line"
                    x-cloak
                    x-transition:enter="transition duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
                    x-transition:enter-start="opacity-0 scale-75"
                    x-transition:enter-end="opacity-100 scale-100"
                    class="sf-chip sf-chip-glass mb-4 !flex w-fit !gap-1.5 !px-3 !py-1.5 !text-sm !font-semibold {{ $banners->isEmpty() ? 'lg:mx-auto' : '' }}"
                >
                    <svg class="h-4 w-4 shrink-0 text-brand" viewBox="0 0 20 20" fill="none"><path d="M10 2c-3 0-5.5 2.3-5.5 5.6C4.5 11.5 10 18 10 18s5.5-6.5 5.5-10.4C15.5 4.3 13 2 10 2Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" /><circle cx="10" cy="7.6" r="2" stroke="currentColor" stroke-width="1.5" /></svg>
                    <span>Delivering to <span x-text="line" class="text-forest"></span></span>
                </div>

                <span class="sf-eyebrow {{ $banners->isEmpty() ? 'lg:justify-center' : '' }}">Your health, our priority</span>
                <h1 class="mt-3 font-display text-4xl font-medium leading-[1.12] text-forest lg:text-[3.4rem]">
                    <span class="sf-gradient-text">Medicines, lab tests, and doctors</span> &mdash; sorted, without <span class="sf-mark">leaving home.</span>
                </h1>
                <p class="mt-5 max-w-md text-ink-soft {{ $banners->isEmpty() ? 'lg:mx-auto' : '' }}">
                    Susthayan brings genuine medicines, at-home lab collection, and verified doctor
                    appointments together, so managing your family's health takes minutes, not a whole afternoon.
                </p>
                <div class="mt-8 flex flex-wrap gap-3 {{ $banners->isEmpty() ? 'lg:justify-center' : '' }}">
                    <a href="{{ route('storefront.categories') }}" wire:navigate class="group inline-flex items-center gap-2 rounded-full bg-brand px-7 py-3.5 text-base font-semibold text-white">
                        Browse medicines
                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none"><path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a href="{{ route('storefront.lab-tests') }}" wire:navigate class="rounded-full border border-line px-7 py-3.5 text-base font-semibold text-ink hover:border-brand hover:text-brand">
                        Book a lab test
                    </a>
                </div>

                {{-- Floating trust chips --}}
                <div class="mt-8 flex flex-wrap gap-2.5 {{ $banners->isEmpty() ? 'lg:justify-center' : '' }}">
                    <span class="sf-chip sf-chip-glass sf-float !px-3 !py-1.5" style="animation-delay: 0s"><span class="h-2 w-2 rounded-full bg-gradient-to-br from-lime to-leaf-500"></span>100% genuine</span>
                    <span class="sf-chip sf-chip-glass sf-float !px-3 !py-1.5" style="animation-delay: -2s"><span class="h-2 w-2 rounded-full bg-gradient-to-br from-mint to-jade"></span>Pharmacist verified</span>
                    <span class="sf-chip sf-chip-glass sf-float !px-3 !py-1.5" style="animation-delay: -4s"><span class="h-2 w-2 rounded-full bg-gradient-to-br from-seafoam to-forest"></span>Same-day delivery</span>
                </div>
            </div>

            @if ($banners->isNotEmpty())
                <div class="relative">
                <span class="pointer-events-none absolute -inset-5 -z-10 rounded-[2.5rem] bg-[conic-gradient(from_90deg,rgb(195_236_122/0.6),rgb(139_232_188/0.5),rgb(42_154_108/0.45),rgb(195_236_122/0.6))] opacity-70 blur-3xl" aria-hidden="true"></span>
                <div
                    class="relative aspect-[4/3] overflow-hidden rounded-3xl border border-white/80 bg-mist shadow-2xl shadow-forest/25 ring-1 ring-white/60"
                    x-data="{ current: 0, total: {{ $banners->count() }} }"
                    x-init="setInterval(() => { current = (current + 1) % total }, 5000)"
                >
                    @foreach ($banners as $i => $banner)
                        <div
                            class="absolute inset-0 transition-opacity duration-[1400ms] ease-in-out"
                            :class="current === {{ $i }} ? 'opacity-100 z-[1]' : 'opacity-0 z-0'"
                            :aria-hidden="current !== {{ $i }}"
                        >
                            @if ($banner->image_url)
                                {{-- Slow push-in while the slide is showing --}}
                                <img src="{{ $banner->image_url }}" alt="{{ $banner->headline }}" class="sf-fade absolute inset-0 h-full w-full object-cover transition-transform duration-[6000ms] ease-out" :class="current === {{ $i }} ? 'scale-110' : 'scale-100'">
                            @endif
                            {{-- Scrim so white overlay text stays legible regardless of the image underneath --}}
                            <div class="absolute inset-0 bg-gradient-to-t from-forest/85 via-forest/15 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-6">
                                @if ($banner->badge_text)
                                    <span class="inline-flex rounded-full border border-white/25 bg-white/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-white backdrop-blur-md">{{ $banner->badge_text }}</span>
                                @endif
                                <p class="mt-1 font-display text-xl font-medium text-white">{{ $banner->headline }}</p>
                                @if ($banner->subtitle)
                                    <p class="text-sm text-white/85">{{ $banner->subtitle }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if ($banners->count() > 1)
                        <div class="absolute bottom-3 left-1/2 z-10 flex -translate-x-1/2 gap-1.5">
                            @foreach ($banners as $i => $banner)
                                <button
                                    @click="current = {{ $i }}"
                                    :class="current === {{ $i }} ? 'w-6 bg-gradient-to-r from-lime to-mint' : 'w-1.5 bg-white/50'"
                                    class="h-1.5 rounded-full transition-all duration-500"
                                    aria-label="Show slide {{ $i + 1 }}"
                                ></button>
                            @endforeach
                        </div>
                    @endif
                </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Quick categories --}}
    <section class="mx-auto max-w-7xl px-6 py-10">
        <span class="sf-eyebrow">Explore</span>
        <h2 class="mt-1 font-display text-2xl font-medium text-ink">Shop by category</h2>
        <div class="sf-reveal mt-6 grid grid-cols-3 gap-4 sm:grid-cols-6">
            @foreach ([
                ['name' => 'Medicines', 'icon' => '💊'],
                ['name' => 'Mother & Baby', 'icon' => '🍼'],
                ['name' => 'Vitamins', 'icon' => '🌿'],
                ['name' => 'Skin Care', 'icon' => '🧴'],
                ['name' => 'Diabetic Care', 'icon' => '🩺'],
                ['name' => 'Ayurveda', 'icon' => '🍃'],
            ] as $category)
                <a href="{{ route('storefront.products.index', ['q' => $category['name']]) }}" wire:navigate class="group flex flex-col items-center gap-2.5 rounded-2xl border border-line bg-surface p-4 text-center hover:border-brand">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-leaf-50 via-white to-mint/40 text-2xl shadow-inner ring-1 ring-white transition-transform duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)] group-hover:-rotate-6 group-hover:scale-110">{{ $category['icon'] }}</span>
                    <span class="text-xs font-semibold text-ink">{{ $category['name'] }}</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Featured products --}}
    <section class="mx-auto max-w-7xl px-6 py-10">
        <div class="flex items-end justify-between">
            <div>
                <span class="sf-eyebrow">Fresh in</span>
                <h2 class="mt-1 font-display text-2xl font-medium text-ink">Newly added</h2>
            </div>
            <a href="{{ route('storefront.products.index') }}" wire:navigate class="group inline-flex items-center gap-1 rounded-full border border-line px-4 py-2 text-sm font-semibold text-brand hover:border-brand">
                View all
                <svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none"><path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </a>
        </div>
        <div class="sf-reveal mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($products as $product)
                <x-storefront.product-card :product="$product" />
            @empty
                <p class="col-span-full text-sm text-ink-soft">No products yet.</p>
            @endforelse
        </div>
    </section>

    {{-- Recently viewed --}}
    @if ($recentlyViewed->isNotEmpty())
        <section class="mx-auto max-w-7xl px-6 py-10">
            <span class="sf-eyebrow">Pick up where you left off</span>
            <h2 class="mt-1 font-display text-2xl font-medium text-ink">Recently viewed</h2>
            <div class="sf-reveal mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($recentlyViewed as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Similar to what you've viewed --}}
    @if ($similarProducts->isNotEmpty())
        <section class="mx-auto max-w-7xl px-6 py-10">
            <span class="sf-eyebrow">For you</span>
            <h2 class="mt-1 font-display text-2xl font-medium text-ink">Because you looked at similar items</h2>
            <div class="sf-reveal mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($similarProducts as $product)
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Trust strip --}}
    <section class="mx-auto max-w-7xl px-6 py-10">
        <div class="sf-reveal grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ([
                ['title' => '100% genuine medicines', 'body' => 'Sourced directly from licensed manufacturers and distributors.', 'icon' => 'M12 3 20 6v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3.5 9 2.5 2.5L16 9.5', 'tone' => 'from-lime to-leaf-500'],
                ['title' => 'Verified by real pharmacists', 'body' => 'Every prescription order is checked before it ships.', 'icon' => 'M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 14l2 2 4-4', 'tone' => 'from-mint to-jade'],
                ['title' => 'Same-day delivery', 'body' => 'Order before 6pm and get it at your door the same evening.', 'icon' => 'M3 6h11v10H3V6Zm11 3h4l3 3v4h-7M7.5 19.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z', 'tone' => 'from-seafoam to-forest'],
            ] as $perk)
                <div class="sf-glass sf-card rounded-2xl border p-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br {{ $perk['tone'] }} text-white shadow-lg shadow-forest/20">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="{{ $perk['icon'] }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                    <p class="mt-4 font-display text-lg font-medium text-forest">{{ $perk['title'] }}</p>
                    <p class="mt-1.5 text-sm text-ink-soft">{{ $perk['body'] }}</p>
                </div>
            @endforeach
        </div>
    </section>
</x-layouts.storefront>
