<x-layouts.app title="Products & Pricing">
    @php
        $filterParams = request()->only(\App\Support\CatalogueFilters::KEYS);
        $selectedBrands = array_map('strval', (array) request('brands', []));
        $selectedManufacturers = array_values(array_filter((array) request('manufacturers', []), fn ($m) => trim((string) $m) !== ''));
        $brandOptions = collect([['value' => 'none', 'label' => 'No brand']])
            ->concat($brands->map(fn ($b) => ['value' => (string) $b->id, 'label' => $b->name]))
            ->values();
        $pageIds = $products->pluck('id')->values();
        $selectionKey = 'catalogue-selection:'.md5(json_encode($filterParams));
    @endphp

    @if (session('success'))
        <div class="mb-6 flex items-center gap-2 rounded-lg border border-success-500/30 bg-success-50 px-4 py-2.5 text-sm text-success-600">
            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 flex-shrink-0"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <x-portal.page-header
        title="Products & pricing"
        highlight="pricing"
        subtitle="Filter by brand or manufacturer, tick products (or select everything that matches), download them as a sheet, edit prices, batches and details in Excel, and upload it back."
    >
        <x-slot:actions>
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-border px-3.5 py-2 text-sm font-medium text-ink hover:bg-canvas">Categories</a>
            <a href="{{ route('admin.brands.index') }}" class="rounded-lg border border-border px-3.5 py-2 text-sm font-medium text-ink hover:bg-canvas">Brands</a>
            <a href="{{ route('admin.products.import.create') }}" class="rounded-lg border border-border px-3.5 py-2 text-sm font-medium text-ink hover:bg-canvas" title="First-time import of a large medicine list">Bulk import</a>
            <a href="{{ route('admin.products.sheet.index') }}" class="rounded-lg border border-border px-3.5 py-2 text-sm font-medium text-ink hover:bg-canvas">Sheet uploads</a>
            @if (auth()->user()->hasRole('Super Admin'))
                <a href="{{ route('admin.products.sheet.create') }}" class="rounded-lg border border-primary-500 px-3.5 py-2 text-sm font-medium text-primary-600 hover:bg-primary-50">Upload edited sheet</a>
            @endif
            <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">+ Add product</a>
        </x-slot:actions>
    </x-portal.page-header>

    {{-- Filters --}}
    <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Name or barcode" class="w-56 rounded-lg border border-border px-3 py-2 text-sm">
        </div>

        <div class="w-64" x-data="chipPicker({ name: 'brands[]', options: @js($brandOptions), selected: @js($selectedBrands) })">
            <label class="mb-1 block text-xs font-medium text-ink-muted">Brands</label>
            @include('admin.products._chip-picker', ['placeholder' => 'Any brand'])
        </div>

        <div class="w-64" x-data="chipPicker({ name: 'manufacturers[]', url: @js(route('admin.products.manufacturers')), selected: @js(collect($selectedManufacturers)->map(fn ($m) => ['value' => $m, 'label' => $m])->values()) })">
            <label class="mb-1 block text-xs font-medium text-ink-muted">Manufacturers</label>
            @include('admin.products._chip-picker', ['placeholder' => 'Any manufacturer'])
        </div>

        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Category</label>
            <select name="category_id" class="max-w-[12rem] rounded-lg border border-border px-3 py-2 text-sm">
                <option value="">All</option>
                <option value="none" @selected(request('category_id') === 'none')>Uncategorised</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
            <select name="status" class="rounded-lg border border-border px-3 py-2 text-sm">
                <option value="">All</option>
                <option value="active" @selected(request('status') === 'active')>On storefront</option>
                <option value="removed" @selected(request('status') === 'removed')>Removed</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Prescription</label>
            <select name="rx" class="rounded-lg border border-border px-3 py-2 text-sm">
                <option value="">All</option>
                <option value="yes" @selected(request('rx') === 'yes')>Rx only</option>
                <option value="no" @selected(request('rx') === 'no')>No Rx</option>
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
        @if ($filtered)
            <a href="{{ route('admin.products.index') }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
        @endif
    </form>

    <div
        x-data="catalogueSelection(@js($pageIds), {{ $products->total() }}, @js($selectionKey))"
        class="rounded-xl border border-border bg-canvas-raised"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
            <p class="text-sm text-ink-muted">
                <span class="font-display font-semibold text-ink">{{ number_format($products->total()) }}</span> {{ Str::plural('product', $products->total()) }}
                @if ($filtered) <span class="text-xs">&middot; {{ $filterSummary }}</span> @endif
            </p>
            <form method="POST" action="{{ route('admin.products.destroy-all') }}" onsubmit="return confirm(@js($filtered ? 'Delete all '.number_format($products->total()).' products matching these filters?' : 'Delete ALL products in the catalogue?') + ' Any with real order or purchase history will be removed from the storefront instead of deleted outright. This cannot be undone.')">
                @csrf
                @method('DELETE')
                @foreach ($filterParams as $key => $value)
                    @foreach ((array) $value as $v)
                        <input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $v }}">
                    @endforeach
                @endforeach
                <button type="submit" class="rounded-lg border border-danger-500 px-3 py-1.5 text-xs font-medium text-danger-500 hover:bg-danger-50">
                    Delete {{ $filtered ? 'matching' : 'all' }}
                </button>
            </form>
        </div>

        {{-- Gmail-style "select everything that matches" --}}
        <div x-show="pageFullySelected && total > pageIds.length && !all" x-cloak class="border-t border-border bg-primary-50/60 px-5 py-2 text-center text-sm">
            All <span x-text="pageIds.length"></span> on this page are selected.
            <button type="button" @click="all = true" class="font-semibold text-primary-600 underline">Select all {{ number_format($products->total()) }} matching products</button>
        </div>
        <div x-show="all" x-cloak class="border-t border-border bg-primary-50/60 px-5 py-2 text-center text-sm">
            All {{ number_format($products->total()) }} matching products are selected.
            <button type="button" @click="clear()" class="font-semibold text-primary-600 underline">Clear selection</button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                        <th class="w-10 py-3 pl-5">
                            <input type="checkbox" :checked="pageFullySelected || all" :indeterminate="!all && pageSomeSelected && !pageFullySelected" @change="togglePage($event.target.checked)" aria-label="Select this page">
                        </th>
                        <th class="px-5 py-3 font-medium">Product</th>
                        <th class="px-5 py-3 font-medium">Brand / manufacturer</th>
                        <th class="px-5 py-3 font-medium">Category</th>
                        <th class="px-5 py-3 font-medium">Schedule</th>
                        <th class="px-5 py-3 font-medium">Global price</th>
                        <th class="px-5 py-3 font-medium">Franchise overrides</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($products as $product)
                        @php
                            $globalPrice = $product->prices->firstWhere('franchise_id', null);
                            $overrideCount = $product->prices->whereNotNull('franchise_id')->count();
                        @endphp
                        <tr :class="isSelected({{ $product->id }}) ? 'bg-primary-50/40' : ''">
                            <td class="py-3 pl-5">
                                <input type="checkbox" :checked="isSelected({{ $product->id }})" @change="toggle({{ $product->id }}, $event.target.checked)" aria-label="Select {{ $product->name }}">
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium">{{ $product->name }}</p>
                                <p class="font-code text-[11px] text-ink-muted">ID {{ $product->id }}{{ $product->barcode ? ' · '.$product->barcode : '' }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <p>{{ $product->brand?->name ?? '—' }}</p>
                                @if ($product->manufacturer)
                                    <p class="text-xs text-ink-muted">{{ $product->manufacturer }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-ink-muted">{{ $product->category?->name ?? '—' }}</td>
                            <td class="px-5 py-3">
                                @if ($product->drug_schedule !== 'otc')
                                    <span class="whitespace-nowrap rounded-full bg-honey-50 px-2 py-0.5 text-xs font-medium uppercase text-honey-600">
                                        Schedule {{ strtoupper($product->drug_schedule) }}
                                    </span>
                                @else
                                    <span class="text-xs text-ink-muted">OTC</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-code text-xs">
                                {{ $globalPrice ? '₹'.number_format($globalPrice->selling_price, 2) : '—' }}
                                @if ($globalPrice && $globalPrice->mrp > $globalPrice->selling_price)
                                    <span class="block text-[11px] text-ink-muted line-through">₹{{ number_format($globalPrice->mrp, 2) }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-ink-muted">
                                {{ $overrideCount > 0 ? "{$overrideCount} franchise-specific" : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @unless ($product->is_active)
                                    <span class="mr-2 rounded bg-danger-50 px-1.5 py-0.5 text-[10px] font-medium text-danger-600">Removed</span>
                                @endunless
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-sm font-medium text-primary-500 hover:underline">Edit</a>
                                @if ($product->is_active)
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="ml-3 inline" onsubmit="return confirm('Delete this product? If it has no order or purchase history, it will be permanently removed. Otherwise, it will be taken off the storefront instead.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-danger-500 hover:underline">Delete</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.products.restore', $product) }}" class="ml-3 inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-sm font-medium text-success-600 hover:underline">Restore</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-ink-muted">
                                @if ($filtered)
                                    No products match these filters.
                                @else
                                    No products yet. <a href="{{ route('admin.products.create') }}" class="font-medium text-primary-500 hover:underline">Add the first one</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Selection action bar (teleported: the page's rise animation would trap position:fixed) --}}
        <template x-teleport="body">
            <div x-show="count > 0" x-cloak x-transition.opacity class="fixed inset-x-0 bottom-5 z-40 flex justify-center px-4">
                <form method="POST" action="{{ route('admin.products.sheet.export') }}" class="glass glass-pop flex flex-wrap items-center gap-3 rounded-2xl border px-4 py-3 shadow-xl">
                    @csrf
                    <template x-if="all">
                        <div>
                            <input type="hidden" name="all" value="1">
                            @foreach ($filterParams as $key => $value)
                                @foreach ((array) $value as $v)
                                    <input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $v }}">
                                @endforeach
                            @endforeach
                        </div>
                    </template>
                    <template x-if="!all">
                        <div>
                            <template x-for="id in selected" :key="id">
                                <input type="hidden" name="ids[]" :value="id">
                            </template>
                        </div>
                    </template>

                    <p class="text-sm"><span class="font-display font-semibold" x-text="countLabel"></span> selected</p>
                    <button type="submit" name="sheet" value="products" class="rounded-lg bg-primary-500 px-3.5 py-2 text-sm font-medium text-white hover:bg-primary-600">Download product sheet</button>
                    <button type="submit" name="sheet" value="stock" class="rounded-lg border border-primary-500 px-3.5 py-2 text-sm font-medium text-primary-600 hover:bg-primary-50" title="Batches, expiry, quantity and rate of the head office's own stock">Download stock sheet</button>
                    <button type="button" @click="clear()" class="text-xs text-ink-muted underline hover:text-ink">Clear</button>
                </form>
            </div>
        </template>
    </div>

    @if ($products->hasPages())
        <div class="mt-4">{{ $products->links() }}</div>
    @endif

    <script>
        function catalogueSelection(pageIds, total, storageKey) {
            let saved = [];
            try { saved = JSON.parse(sessionStorage.getItem(storageKey) || '[]'); } catch (e) {}

            return {
                pageIds,
                total,
                selected: Array.isArray(saved) ? saved : [],
                all: false,
                get count() { return this.all ? this.total : this.selected.length; },
                get countLabel() { return this.count.toLocaleString('en-IN') + (this.count === 1 ? ' product' : ' products'); },
                get pageFullySelected() { return this.pageIds.length > 0 && this.pageIds.every(id => this.selected.includes(id)); },
                get pageSomeSelected() { return this.pageIds.some(id => this.selected.includes(id)); },
                isSelected(id) { return this.all || this.selected.includes(id); },
                toggle(id, on) {
                    if (this.all) { this.all = false; this.selected = [...this.pageIds]; }
                    this.selected = on ? [...new Set([...this.selected, id])] : this.selected.filter(x => x !== id);
                    this.persist();
                },
                togglePage(on) {
                    this.all = false;
                    this.selected = on
                        ? [...new Set([...this.selected, ...this.pageIds])]
                        : this.selected.filter(id => !this.pageIds.includes(id));
                    this.persist();
                },
                clear() { this.all = false; this.selected = []; this.persist(); },
                persist() { try { sessionStorage.setItem(storageKey, JSON.stringify(this.selected)); } catch (e) {} },
            };
        }

        function chipPicker({ name, options = null, url = null, selected = [] }) {
            const byValue = (list) => list.map(v => (typeof v === 'object' ? v : (options || []).find(o => o.value === String(v)) || { value: String(v), label: String(v) }));

            return {
                name,
                query: '',
                open: false,
                chosen: byValue(selected),
                remote: [],
                async search() {
                    if (!url) return;
                    try {
                        const res = await fetch(url + '?q=' + encodeURIComponent(this.query), { headers: { Accept: 'application/json' } });
                        this.remote = (await res.json()).map(m => ({ value: m, label: m }));
                    } catch (e) { this.remote = []; }
                },
                get matches() {
                    const q = this.query.trim().toLowerCase();
                    const pool = url ? this.remote : (options || []);
                    return pool
                        .filter(o => !this.chosen.some(c => c.value === o.value))
                        .filter(o => !q || o.label.toLowerCase().includes(q))
                        .slice(0, 12);
                },
                pick(option) { this.chosen.push(option); this.query = ''; this.$refs.input.focus(); },
                remove(value) { this.chosen = this.chosen.filter(c => c.value !== value); },
            };
        }
    </script>
</x-layouts.app>
