<!DOCTYPE html>
<html lang="en" class="storefront">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0A4A38">
    <title>{{ $title ?? 'Susthayan - Your Health, Our Priority' }}</title>
    <meta name="description" content="{{ $description ?? 'Genuine medicines, at-home lab tests, and verified doctor appointments, delivered.' }}">
    {{-- Search & sharing: one canonical address per page, link previews,
         and the site-ownership codes set in admin (Marketing → Connections). --}}
    @php $canonicalUrl = $canonical ?? url()->current(); @endphp
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ config('app.name', 'Susthayan') }}">
    <meta property="og:type" content="{{ $ogType ?? 'website' }}">
    <meta property="og:title" content="{{ $title ?? 'Susthayan - Your Health, Our Priority' }}">
    <meta property="og:description" content="{{ $description ?? 'Genuine medicines, at-home lab tests, and verified doctor appointments, delivered.' }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    @isset($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
    @endisset
    <meta name="twitter:card" content="{{ isset($ogImage) ? 'summary_large_image' : 'summary' }}">
    @foreach (\App\Services\Marketing\VerificationTags::all() as $metaName => $metaContent)
        <meta name="{{ $metaName }}" content="{{ $metaContent }}">
    @endforeach
    {{ $head ?? '' }}
    {{-- Marks the page for the motion layer before first paint, so content
         waiting to reveal never flashes in and out. If storefront.js never
         arrives (blocked, failed), the fallback removes the mark and
         everything simply shows. --}}
    <script>
        document.documentElement.classList.add('sf-js');
        setTimeout(function () { if (! window.__sfMotion) { document.documentElement.classList.remove('sf-js'); } }, 2500);
    </script>
    @vite(['resources/css/storefront.css', 'resources/js/storefront.js'])
    @livewireStyles
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body class="storefront flex min-h-screen flex-col text-ink">
    {{-- Slowly drifting green aurora behind every page. Persisted across
         wire:navigate so it keeps flowing instead of restarting. --}}
    @persist('sf-aurora')
        <div class="sf-aurora" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
    @endpersist

    @livewire('storefront.header')

    <main class="flex-1">
        {{ $slot }}
    </main>

    <x-storefront.footer />

    {{-- "Added to cart" pop-up --}}
    <div
        x-data="{
            show: false,
            name: '',
            timer: null,
            open(detail) {
                this.name = (detail && (detail.name || (detail[0] && detail[0].name))) || 'Item';
                this.show = false;
                this.$nextTick(() => { this.show = true; });
                clearTimeout(this.timer);
                this.timer = setTimeout(() => { this.show = false; }, 2800);
            },
        }"
        x-on:added-to-cart.window="open($event.detail)"
        class="pointer-events-none fixed inset-x-0 bottom-5 z-50 flex justify-center px-4 sm:bottom-8"
        aria-live="polite"
    >
        <div
            x-show="show"
            x-cloak
            x-transition:enter="transition duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)]"
            x-transition:enter-start="opacity-0 translate-y-6 scale-75"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition duration-300 ease-in"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-90"
            class="sf-pop-surface pointer-events-auto flex max-w-md items-center gap-3 rounded-2xl py-2.5 pl-2.5 pr-3"
        >
            <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-leaf-400 via-brand to-forest text-white shadow-lg shadow-forest/30">
                <svg class="sf-check h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
            <span class="min-w-0">
                <span class="block text-xs font-semibold uppercase tracking-wider text-leaf-700">Added to cart</span>
                <span class="block truncate text-sm font-medium text-ink" x-text="name"></span>
            </span>
            <a href="{{ route('storefront.cart') }}" wire:navigate class="ml-2 shrink-0 rounded-full bg-brand px-4 py-2 text-xs font-semibold text-white">View cart</a>
        </div>
    </div>

    @livewireScripts
</body>
</html>
