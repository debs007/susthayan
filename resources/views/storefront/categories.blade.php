<x-layouts.storefront title="Shop by Category - Susthayan">
    <div class="mx-auto max-w-7xl px-6 py-10">
        <span class="sf-eyebrow">Browse</span>
        <h1 class="mt-1 font-display text-3xl font-medium text-forest">Shop by <span class="sf-gradient-text">category</span></h1>

        @if ($categories->isEmpty())
            <p class="mt-6 text-sm text-ink-soft">No categories yet.</p>
        @else
            <div class="sf-reveal mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($categories as $category)
                    @php $tones = ['from-lime/70 to-leaf-400', 'from-mint to-jade', 'from-seafoam to-leaf-600', 'from-leaf-200 to-forest']; @endphp
                    <a href="{{ route('storefront.products.index', ['category_id' => $category->id]) }}" wire:navigate class="group flex flex-col items-center justify-center gap-2.5 rounded-2xl border border-line bg-surface p-5 text-center hover:border-brand">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br {{ $tones[$loop->index % 4] }} font-display text-lg font-semibold text-white shadow-lg shadow-forest/20 transition-transform duration-500 ease-[cubic-bezier(0.34,1.56,0.64,1)] group-hover:-rotate-6 group-hover:scale-110">{{ \Illuminate\Support\Str::of($category->name)->substr(0, 1)->upper() }}</span>
                        <span class="text-sm font-semibold text-ink">{{ $category->name }}</span>
                        <span class="sf-chip sf-chip-green !py-0.5 !text-[11px]">{{ $category->products_count }} items</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($sampleProducts->isNotEmpty())
            <section class="mt-14">
                <span class="sf-eyebrow">Trending</span>
                <h2 class="mt-1 font-display text-2xl font-medium text-ink">Popular across categories</h2>
                <div class="sf-reveal mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($sampleProducts as $product)
                        <x-storefront.product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($brands->isNotEmpty())
            <section class="mt-14">
                <span class="sf-eyebrow">Trusted names</span>
                <h2 class="mt-1 font-display text-2xl font-medium text-ink">Top brands</h2>
                <div class="sf-reveal mt-5 flex flex-wrap gap-3">
                    @foreach ($brands as $brand)
                        <a href="{{ route('storefront.products.index', ['brand_id' => $brand->id]) }}" wire:navigate class="flex items-center gap-2 rounded-full border border-line bg-surface px-4 py-2 hover:border-brand">
                            @if ($brand->logo_url)
                                <img src="{{ $brand->logo_url }}" alt="" class="h-5 w-5 object-contain">
                            @endif
                            <span class="text-sm font-semibold text-ink">{{ $brand->name }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.storefront>
