@php
    // Search-result details: description, link-preview image, and Product
    // structured data (price, availability, brand) for Google.
    $seoPrice = $product->resolved_price;
    $seoDescription = \Illuminate\Support\Str::limit(trim(strip_tags((string) $product->description)) ?: trim(
        $product->name.($product->salt_composition ? ' ('.$product->salt_composition.')' : '').($product->manufacturer ? ' by '.$product->manufacturer : '')
        .' - order online from '.config('app.name', 'Susthayan').' with home delivery.'
    ), 155, '…');
    $seoSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $seoDescription,
        'image' => $product->image_url ?: null,
        'sku' => (string) $product->id,
        'gtin13' => preg_match('/^\d{13}$/', (string) $product->barcode) ? $product->barcode : null,
        'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
        'category' => $product->category?->name,
        'offers' => $seoPrice ? [
            '@type' => 'Offer',
            'url' => route('storefront.products.show', $product),
            'priceCurrency' => 'INR',
            'price' => number_format((float) $seoPrice->selling_price, 2, '.', ''),
            'availability' => ($product->resolved_stock ?? 0) > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ] : null,
    ]);
    $seoBreadcrumbs = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_values(array_filter([
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Shop', 'item' => route('storefront.categories')],
            $product->category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $product->category->name, 'item' => route('storefront.products.index', ['category_id' => $product->category_id])] : null,
            ['@type' => 'ListItem', 'position' => $product->category ? 3 : 2, 'name' => $product->name],
        ])),
    ];
@endphp
<x-layouts.storefront
    :title="$product->name.' - Susthayan'"
    :description="$seoDescription"
    :canonical="route('storefront.products.show', $product)"
    og-type="product"
    :og-image="$product->image_url ?: null"
>
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        <script type="application/ld+json">{!! json_encode($seoBreadcrumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </x-slot:head>
    @php
        $price = $product->resolved_price;
        $hasDiscount = $price && (float) $price->mrp > (float) $price->selling_price;
        $discountPercent = $hasDiscount ? (int) round((1 - (float) $price->selling_price / (float) $price->mrp) * 100) : 0;
        $savings = $hasDiscount ? number_format((float) $price->mrp - (float) $price->selling_price, 2) : null;
    @endphp

    <div class="mx-auto max-w-6xl px-6 py-10">
        <nav class="mb-6 flex flex-wrap items-center gap-1.5 text-xs text-ink-faint">
            <a href="{{ route('storefront.categories') }}" wire:navigate class="rounded-full px-2 py-1 transition hover:bg-white/70 hover:text-brand">Shop</a>
            @if ($product->category)
                <span>/</span>
                <a href="{{ route('storefront.products.index', ['category_id' => $product->category_id]) }}" wire:navigate class="rounded-full px-2 py-1 transition hover:bg-white/70 hover:text-brand">{{ $product->category->name }}</a>
            @endif
            <span>/</span>
            <span class="rounded-full bg-white/60 px-2.5 py-1 font-medium text-ink-soft">{{ $product->name }}</span>
        </nav>

        <div class="grid grid-cols-1 items-start gap-10 md:grid-cols-2">
            {{-- Image stage: white box (photos are shot on white). Hover to
                 zoom - the zoom glides after the pointer - and on touch,
                 pinch with two fingers; it springs back on release. --}}
            <div class="md:sticky md:top-28">
                <div class="sf-tilt relative">
                    {{-- Green halo behind the box --}}
                    <span class="pointer-events-none absolute -inset-4 -z-10 rounded-[2.5rem] bg-[conic-gradient(from_180deg,rgb(195_236_122/0.55),rgb(139_232_188/0.45),rgb(42_154_108/0.35),rgb(195_236_122/0.55))] opacity-70 blur-2xl" aria-hidden="true"></span>
                    <div class="sf-solid relative overflow-hidden rounded-3xl border">
                        <div class="sf-zoom sf-well relative aspect-square bg-white p-8" data-zoom="2">
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="sf-fade h-full w-full object-contain" decoding="async" fetchpriority="high">
                            @else
                                <div class="flex h-full items-center justify-center text-ink-faint">No image</div>
                            @endif
                        </div>
                        @if ($discountPercent > 0)
                            <span class="sf-chip sf-chip-solid sf-pop-in absolute left-4 top-4 !px-3 !py-1.5 !text-xs">{{ $discountPercent }}% off</span>
                        @endif
                        @if ($product->image_url)
                            <span class="sf-chip sf-chip-glass pointer-events-none absolute bottom-4 right-4 !text-[11px]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none"><circle cx="9" cy="9" r="5.5" stroke="currentColor" stroke-width="1.6" /><path d="M13 13l4 4M9 7v4M7 9h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
                                <span class="hidden sm:inline">Hover to zoom</span><span class="sm:hidden">Pinch to zoom</span>
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="sf-reveal space-y-0">
                <div>
                    @if ($product->brand)
                        <span class="sf-eyebrow">{{ $product->brand->name }}</span>
                    @endif
                    <h1 class="mt-2 font-display text-3xl font-semibold leading-tight text-forest">{{ $product->name }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                        @if ($product->unit)
                            <span>{{ $product->unit }}</span>
                        @endif
                        @if ($product->prescription_required)
                            <span class="sf-chip sf-chip-amber sf-dot">Prescription required at checkout</span>
                        @endif
                    </div>
                    @if ($product->salt_composition)
                        <p class="mt-2 text-xs text-ink-faint">{{ $product->salt_composition }}</p>
                    @endif
                </div>

                <div class="sf-glass mt-6 rounded-2xl border p-5">
                    <div class="flex flex-wrap items-end gap-3">
                        @if ($price)
                            {{-- Counts up to the price on arrival --}}
                            <span class="font-display text-4xl font-semibold tracking-tight text-forest" data-count-to="{{ number_format((float) $price->selling_price, 2, '.', '') }}" data-count-prefix="₹">₹{{ $price->selling_price }}</span>
                            @if ($hasDiscount)
                                <span class="pb-1 text-ink-faint line-through">₹{{ $price->mrp }}</span>
                                <span class="sf-chip sf-chip-lime mb-1.5">You save ₹{{ $savings }}</span>
                            @endif
                        @else
                            <span class="text-ink-faint">Price unavailable</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-ink-faint">Inclusive of all taxes</p>

                    <div class="mt-5 max-w-sm">
                        {{-- Every catalogued product is always purchasable - a
                             franchise's stock is a fulfillment-side concern
                             handled after the order is placed. --}}
                        @livewire('storefront.add-to-cart', ['productId' => $product->id, 'inStock' => true], key('add-to-cart-detail-'.$product->id))
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2.5">
                    @foreach ([
                        ['label' => '100% genuine', 'icon' => 'M12 3 20 6v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3Zm-3.5 9 2.5 2.5L16 9.5'],
                        ['label' => 'Pharmacist checked', 'icon' => 'M9 3h6m-5 0v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3'],
                        ['label' => 'Same-day delivery', 'icon' => 'M3 6h11v10H3V6Zm11 3h4l3 3v4h-7M7.5 19.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Zm10 0a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3Z'],
                    ] as $perk)
                        <div class="sf-glass sf-card flex flex-col items-center gap-1.5 rounded-xl border px-2 py-3 text-center">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-leaf-100 to-mint/70 text-leaf-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"><path d="{{ $perk['icon'] }}" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </span>
                            <span class="text-[11px] font-semibold leading-tight text-ink-soft">{{ $perk['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($product->manufacturer)
                    <p class="mt-5 text-xs text-ink-faint">Manufactured by <span class="font-medium text-ink-soft">{{ $product->manufacturer }}</span></p>
                @endif

                @if ($product->description)
                    <div class="sf-glass mt-6 rounded-2xl border p-5" x-data="{ more: false }">
                        <p class="text-sm font-semibold text-ink">Product description</p>
                        <div class="relative mt-2 overflow-hidden transition-[max-height] duration-700 ease-[cubic-bezier(0.2,0.8,0.2,1)]" :style="more ? 'max-height: 2000px' : 'max-height: 9rem'" style="max-height: 9rem">
                            <p class="whitespace-pre-line text-sm leading-relaxed text-ink-soft">{{ $product->description }}</p>
                            <span x-show="! more" class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-white/90 to-transparent" aria-hidden="true"></span>
                        </div>
                        @if (mb_strlen($product->description) > 280)
                            <button type="button" @click="more = ! more" class="mt-2 text-xs font-semibold text-brand hover:underline" x-text="more ? 'Show less' : 'Read more'">Read more</button>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-16">
                <span class="sf-eyebrow">Pairs well with</span>
                <h2 class="mt-1 font-display text-2xl font-medium text-ink">You may also need</h2>
                <div class="sf-reveal mt-5 grid grid-cols-4 gap-3 sm:grid-cols-6 md:grid-cols-8 lg:grid-cols-10">
                    @foreach ($related as $item)
                        <x-storefront.product-thumbnail :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.storefront>
