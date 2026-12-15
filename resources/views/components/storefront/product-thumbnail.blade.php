@props(['product'])

@php
    $price = $product->resolved_price ?? null;
@endphp

<a href="{{ route('storefront.products.show', $product) }}" wire:navigate class="sf-product sf-solid sf-card group block w-full max-w-[130px] overflow-hidden rounded-xl border">
    <div class="sf-well aspect-square w-full overflow-hidden bg-white p-2">
        @if ($product->image_url)
            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="sf-fade h-full w-full object-contain" loading="lazy" decoding="async">
        @else
            <div class="flex h-full items-center justify-center text-[10px] text-ink-faint">No image</div>
        @endif
    </div>
    <div class="border-t border-line/60 bg-gradient-to-b from-white to-leaf-50/60 p-2">
        <p class="line-clamp-2 text-[11px] font-semibold leading-snug text-ink transition-colors group-hover:text-brand">{{ $product->name }}</p>
        @if ($price)
            <p class="mt-0.5 text-xs font-bold text-forest">₹{{ $price->selling_price }}</p>
        @endif
    </div>
</a>
