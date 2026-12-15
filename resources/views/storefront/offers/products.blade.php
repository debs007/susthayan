<x-layouts.storefront :title="$coupon->code.' Offer - Susthayan'">
    <div class="mx-auto max-w-7xl px-6 py-10">
        <a href="{{ route('storefront.offers') }}" wire:navigate class="rounded-full border border-line px-4 py-2 text-sm font-semibold text-ink-soft hover:border-brand hover:text-brand">&larr; All offers</a>

        <div class="mt-4 flex items-center gap-3">
            <span class="font-code rounded-lg bg-gradient-to-r from-leaf-50 to-lime/30 px-3 py-1 text-sm font-bold tracking-wider text-forest ring-1 ring-leaf-200">{{ $coupon->code }}</span>
            <h1 class="sf-gradient-text font-display text-3xl font-medium">
                {{ $coupon->discount_type === 'percentage' ? $coupon->discount_value.'% off' : '₹'.$coupon->discount_value.' off' }}
            </h1>
        </div>
        @if ($coupon->description)
            <p class="mt-2 text-sm text-ink-soft">{{ $coupon->description }}</p>
        @endif

        <div class="sf-reveal mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($products as $product)
                @php
                    $price = $product->resolved_price;
                    $discounted = $price ? max(0, (float) $price->selling_price - $coupon->calculateDiscount((float) $price->selling_price)) : null;
                @endphp
                <a href="{{ route('storefront.products.show', $product) }}" wire:navigate class="sf-product sf-solid sf-card group flex flex-col overflow-hidden rounded-2xl border">
                    <div class="sf-well aspect-square overflow-hidden bg-white p-4">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="sf-fade h-full w-full object-contain" loading="lazy" decoding="async">
                        @endif
                    </div>
                    <div class="border-t border-line/60 bg-gradient-to-b from-white to-leaf-50/60 p-4">
                        <p class="line-clamp-2 text-sm font-semibold text-ink transition-colors group-hover:text-brand">{{ $product->name }}</p>
                        @if ($price)
                            <div class="mt-2 flex items-baseline gap-2">
                                <span class="font-display text-lg font-semibold text-forest">₹{{ number_format($discounted, 2) }}</span>
                                <span class="text-xs text-ink-faint line-through">₹{{ $price->selling_price }}</span>
                            </div>
                        @endif
                    </div>
                </a>
            @empty
                <p class="col-span-full text-sm text-ink-soft">No products are currently linked to this offer.</p>
            @endforelse
        </div>
    </div>
</x-layouts.storefront>
