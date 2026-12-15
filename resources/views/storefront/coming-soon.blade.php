<x-layouts.storefront :title="$title.' - Susthayan'">
    <div class="mx-auto flex min-h-[50vh] max-w-xl flex-col items-center justify-center px-6 text-center">
        <span class="sf-float flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-lime via-leaf-500 to-forest text-white shadow-xl shadow-forest/30">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"><path d="M12 3.5c4.8 2.6 7 6.3 6.5 10.3-.4 3.4-3 6-6.5 6.7-3.5-.7-6.1-3.3-6.5-6.7-.5-4 1.7-7.7 6.5-10.3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /></svg>
        </span>
        <p class="sf-gradient-text mt-6 font-display text-3xl font-medium">{{ $title }}</p>
        <p class="mt-2 text-sm text-ink-soft">This page is being built - check back soon.</p>
        <a href="{{ route('storefront.home') }}" wire:navigate class="mt-6 rounded-full bg-brand px-6 py-2.5 text-sm font-semibold text-white">
            Back to home
        </a>
    </div>
</x-layouts.storefront>
