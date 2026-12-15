<div class="mx-auto max-w-7xl px-6 py-10">
    <div class="mb-6">
        <span class="sf-eyebrow">Shop</span>
        <h1 class="mt-1 font-display text-3xl font-medium text-forest">Find what you need</h1>
    </div>

    <div class="sf-glass mb-6 flex flex-wrap items-center gap-3 rounded-2xl border p-2.5">
        <div class="group flex min-w-[14rem] flex-1 items-center gap-2 rounded-xl border border-transparent bg-white/70 px-4 py-2.5 transition focus-within:border-leaf-300 focus-within:bg-white focus-within:shadow-[0_0_0_4px_rgb(42_154_108/0.14)]">
            <svg class="h-4 w-4 shrink-0 text-ink-faint transition-colors group-focus-within:text-brand" viewBox="0 0 20 20" fill="none"><circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6" /><path d="M14 14L17.5 17.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
            <input wire:model.live.debounce.400ms="search" type="text" placeholder="Search medicines, salts, brands..." class="w-full !bg-transparent text-sm outline-none !shadow-none">
            <svg wire:loading wire:target="search" class="h-4 w-4 shrink-0 animate-spin text-brand" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity="0.25" stroke-width="3" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
        </div>
        <select wire:model.live="sort" class="rounded-xl border border-transparent bg-white/70 px-4 py-2.5 text-sm font-medium outline-none">
            <option value="latest">Newest first</option>
            <option value="name">Name (A-Z)</option>
        </select>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-4">
        {{-- Sidebar filters --}}
        <aside class="lg:col-span-1">
            <div class="sf-glass space-y-6 rounded-2xl border p-4 lg:sticky lg:top-28">
                <div class="flex items-center justify-between px-1">
                    <p class="flex items-center gap-2 text-sm font-semibold text-ink">
                        <svg class="h-4 w-4 text-brand" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M7 12h10M10 18h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                        Filters
                    </p>
                    <button wire:click="clearFilters" class="sf-press rounded-full px-2.5 py-1 text-xs font-semibold text-brand transition hover:bg-white/80">Clear all</button>
                </div>

                <div>
                    <p class="mb-1.5 px-1 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-faint">Category</p>
                    <div class="space-y-0.5">
                        <label class="sf-option text-sm text-ink-soft">
                            <input type="radio" wire:model.live="category_id" value=""> All categories
                        </label>
                        @foreach ($categories as $category)
                            <label class="sf-option text-sm text-ink-soft">
                                <input type="radio" wire:model.live="category_id" value="{{ $category->id }}"> {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="mb-1.5 px-1 text-[11px] font-bold uppercase tracking-[0.14em] text-ink-faint">Brand</p>
                    <div class="max-h-56 space-y-0.5 overflow-y-auto pr-1">
                        <label class="sf-option text-sm text-ink-soft">
                            <input type="radio" wire:model.live="brand_id" value=""> All brands
                        </label>
                        @foreach ($brands as $brand)
                            <label class="sf-option text-sm text-ink-soft">
                                <input type="radio" wire:model.live="brand_id" value="{{ $brand->id }}"> {{ $brand->name }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <label class="sf-option text-sm text-ink-soft">
                    <input type="checkbox" wire:model.live="prescription_only" class="rounded"> Prescription required
                </label>
                <label class="sf-option text-sm text-ink-soft">
                    <input type="checkbox" wire:model.live="otc_only" class="rounded"> No prescription needed
                </label>
            </div>
        </aside>

        {{-- Results --}}
        <div class="lg:col-span-3">
            <p class="mb-4 text-sm text-ink-soft">
                <span class="font-display text-lg font-semibold text-forest">{{ $products->total() }}</span> {{ \Illuminate\Support\Str::plural('product', $products->total()) }} found
            </p>

            {{-- While filters apply, the grid softens; each card carries
                 wire:transition so, in browsers with view transitions, the
                 results glide into their new places instead of jumping. --}}
            <div class="relative">
                <div
                    wire:loading.class="opacity-60 saturate-50 scale-[0.995]"
                    wire:target="search,category_id,brand_id,prescription_only,otc_only,sort"
                    class="sf-reveal grid grid-cols-2 gap-4 transition duration-300 sm:grid-cols-3"
                >
                    @forelse ($products as $product)
                        <div wire:key="browse-{{ $product->id }}" wire:transition>
                            <x-storefront.product-card :product="$product" />
                        </div>
                    @empty
                        <div class="sf-glass col-span-full flex flex-col items-center rounded-2xl border px-6 py-14 text-center">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-leaf-100 to-mint/60 text-leaf-700">
                                <svg class="h-6 w-6" viewBox="0 0 20 20" fill="none"><circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.6" /><path d="M14 14L17.5 17.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" /></svg>
                            </span>
                            <p class="mt-4 font-display text-lg text-ink">No products match these filters</p>
                            <button wire:click="clearFilters" class="mt-3 rounded-full border border-line px-4 py-2 text-sm font-semibold text-brand hover:border-brand">Clear filters</button>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="mt-8">
                {{ $products->links() }}
            </div>
        </div>
    </div>
</div>
