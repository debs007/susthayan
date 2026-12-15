@props(['product'])

@php
    $price = $product->resolved_price ?? null;
    $hasDiscount = $price && (float) $price->mrp > (float) $price->selling_price;
    $discountPercent = $hasDiscount ? (int) round((1 - (float) $price->selling_price / (float) $price->mrp) * 100) : 0;
    // Every catalogued product is always purchasable - a franchise's stock
    // (or lack of it) is a fulfillment-side concern handled after the
    // order is placed, not a reason to block the customer from ordering
    // it.
    $inStock = true;
@endphp

{{-- White box (sf-solid - product photos are shot on white), with the
     glass edge, hover lift, green glow and pointer spotlight (sf-card). --}}
<div class="sf-product sf-solid sf-card group flex h-full flex-col overflow-hidden rounded-2xl border">
    {{-- Matches product-thumbnail.blade.php's proven structure - the
         aspect-square box is a div nested inside the link, not the link
         itself. Every product image renders into the same square box
         regardless of its own natural dimensions, scaled to fit without
         cropping. --}}
    <a href="{{ route('storefront.products.show', $product) }}" wire:navigate class="relative block">
        <div class="sf-well aspect-square w-full shrink-0 overflow-hidden bg-white p-4">
            @if ($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="sf-fade h-full w-full object-contain" loading="lazy" decoding="async">
            @else
                <div class="flex h-full items-center justify-center text-sm text-ink-faint">No image</div>
            @endif
        </div>
        @if ($discountPercent > 0)
            <span class="sf-chip sf-chip-solid absolute left-3 top-3">{{ $discountPercent }}% off</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col gap-1 border-t border-line/60 bg-gradient-to-b from-white to-leaf-50/60 p-4">
        <div class="h-5">
            @if ($product->prescription_required)
                <span class="sf-chip sf-chip-amber sf-dot w-fit !py-0.5 !text-[11px]">Rx required</span>
            @endif
        </div>
        {{-- Reserves space for 2 lines whether the name actually wraps
             that far or not, so a short name and a long one don't leave
             the price sitting at different heights. --}}
        <a href="{{ route('storefront.products.show', $product) }}" wire:navigate class="line-clamp-2 min-h-[2.5rem] text-sm font-semibold text-ink transition-colors hover:text-brand">
            {{ $product->name }}
        </a>
        <p class="h-4 text-xs text-ink-faint">{{ $product->unit }}</p>
        <div class="mt-auto flex items-baseline gap-2 pt-2">
            @if ($price)
                <span class="font-display text-lg font-semibold text-forest">₹{{ $price->selling_price }}</span>
                @if ($hasDiscount)
                    <span class="text-xs text-ink-faint line-through">₹{{ $price->mrp }}</span>
                @endif
            @else
                <span class="text-xs text-ink-faint">Price unavailable</span>
            @endif
        </div>
        <div class="pt-2">
            @livewire('storefront.add-to-cart', ['productId' => $product->id, 'inStock' => $inStock], key('add-to-cart-'.$product->id))
        </div>
    </div>
</div>
