@php
    // Shared by the franchise counter and the admin's head office counter.
    $posRoutes ??= 'franchise.pos.';
    $catalogueMode ??= false;
    $isAdminCounter = $posRoutes === 'admin.pos.';
@endphp
<x-layouts.app :title="$isAdminCounter ? 'POS / Walk-in sale' : 'POS'">
    @if ($isAdminCounter)
        <x-portal.page-header
            title="Walk-in sale"
            highlight="Walk-in"
            subtitle="Sell any catalogue product at the counter - no stock needed. Enter the customer's mobile at checkout: a known number gets the sale in their order history, a new one becomes a customer account. Invoiced straight away as a head office POS order."
        />
    @endif

    @if (session('success'))
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-success-200 bg-success-50 px-4 py-2.5 text-sm text-success-600">
            <span>{{ session('success') }}</span>
            @if (session('sale_order_id'))
                <a href="{{ route($isAdminCounter ? 'admin.orders.show' : 'franchise.orders.show', session('sale_order_id')) }}" class="font-semibold underline">View order &amp; invoice &rarr;</a>
            @endif
        </div>
    @endif

    @error('sale')
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $message }}</div>
    @enderror

    @error('customer_phone')
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $message }}</div>
    @enderror
    @foreach (['name', 'mobile', 'email'] as $field)
        @error($field)
            <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $message }}</div>
        @enderror
    @endforeach

    <div
        x-data='posSale(@json($catalog), {{ $isPharmacist ? 'true' : 'false' }}, @json(route($posRoutes.'customer')), @json(old('customer_phone', '')))'
        class="grid gap-6 lg:grid-cols-3"
    >
        {{-- Product search + grid --}}
        <div class="lg:col-span-2">
            <input
                type="text"
                x-model="search"
                placeholder="Scan barcode or search by name..."
                autofocus
                class="mb-4 w-full rounded-lg border border-border px-4 py-3 text-sm focus:border-primary-500 focus:outline-none"
            >

            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <template x-for="product in filteredProducts" :key="product.id">
                    <button
                        type="button"
                        @click="addToCart(product)"
                        class="rounded-xl border border-border bg-canvas-raised p-4 text-left hover:border-primary-500"
                        :disabled="product.available <= 0"
                        :class="{ 'opacity-40 cursor-not-allowed': product.available <= 0 }"
                    >
                        <p class="text-sm font-medium" x-text="product.name"></p>
                        <p class="mt-1 font-code text-xs text-ink-muted">₹<span x-text="product.price"></span>
                            @if ($catalogueMode)
                                · from catalogue
                            @else
                                · <span x-text="product.available >= {{ \App\Services\Inventory\StockService::UNLIMITED }} ? 'Always' : product.available"></span> in stock
                            @endif
                        </p>
                        <span x-show="product.prescription_required" class="mt-1.5 inline-block rounded-full bg-honey-50 px-1.5 py-0.5 text-[10px] font-medium uppercase text-honey-600">Rx</span>
                    </button>
                </template>

                <p x-show="filteredProducts.length === 0" class="col-span-full py-12 text-center text-sm text-ink-muted">
                    No products match "<span x-text="search"></span>".
                </p>
            </div>
        </div>

        {{-- Cart + checkout --}}
        <div>
            <form method="POST" action="{{ route($posRoutes.'store') }}" class="space-y-4 rounded-xl border border-border bg-canvas-raised p-5">
                @csrf

                <h2 class="font-display font-semibold">Current sale</h2>

                <div class="max-h-96 space-y-2 overflow-y-auto">
                    <template x-for="(item, index) in cart" :key="item.id">
                        <div class="border-b border-border pb-2 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium" x-text="item.name"></p>
                                    <p class="font-code text-xs text-ink-muted">₹<span x-text="item.price"></span> each</p>
                                </div>
                                <input
                                    type="number" min="1" :max="item.available" aria-label="Quantity"
                                    x-model.number="item.quantity"
                                    class="w-14 rounded-lg border border-border px-2 py-1 text-center text-xs"
                                >
                                <button type="button" @click="cart.splice(index, 1)" class="text-danger-500 hover:text-danger-600" aria-label="Remove">
                                    <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                                </button>
                            </div>
                            <div class="mt-1.5 flex items-center gap-1.5">
                                <span class="text-xs text-ink-muted">Discount</span>
                                <span class="inline-flex overflow-hidden rounded-lg border bg-canvas-raised" :class="line(item).error ? 'border-danger-500' : 'border-border'">
                                    <input type="number" min="0" step="0.01" inputmode="decimal" placeholder="0" aria-label="Discount" x-model="item.discount_value" class="w-14 border-0 bg-transparent px-2 py-1 text-right text-xs focus:outline-none">
                                    <select x-model="item.discount_type" aria-label="Discount type" class="border-0 border-l border-border bg-transparent px-1 py-1 text-xs focus:outline-none">
                                        <option value="percent">%</option>
                                        <option value="amount">₹</option>
                                    </select>
                                </span>
                                <span class="ml-auto font-code text-xs">
                                    <span x-show="line(item).discount > 0" class="text-success-600">-₹<span x-text="line(item).discount.toFixed(2)"></span></span>
                                    ₹<span x-text="(line(item).gross - line(item).discount).toFixed(2)"></span>
                                </span>
                            </div>
                            <p x-show="line(item).error" x-text="line(item).error" class="mt-1 text-xs text-danger-600"></p>
                        </div>
                    </template>
                    <p x-show="cart.length === 0" class="py-6 text-center text-sm text-ink-muted">Tap a product to add it.</p>
                </div>

                {{-- Dynamically generated to match items.*.product_id / items.*.quantity --}}
                <template x-for="(item, index) in cart" :key="'input-'+item.id">
                    <div>
                        <input type="hidden" :name="`items[${index}][product_id]`" :value="item.id">
                        <input type="hidden" :name="`items[${index}][quantity]`" :value="item.quantity">
                        <input type="hidden" :name="`items[${index}][discount_type]`" :value="item.discount_type">
                        <input type="hidden" :name="`items[${index}][discount_value]`" :value="item.discount_value">
                    </div>
                </template>

                <div class="space-y-1 border-t border-border pt-3 text-sm">
                    <div class="flex items-center justify-between text-ink-muted"><span>Subtotal</span><span class="font-code">₹<span x-text="totals.gross.toFixed(2)"></span></span></div>
                    <div x-show="totals.discount > 0" x-cloak class="flex items-center justify-between text-success-600"><span>Discount</span><span class="font-code">-₹<span x-text="totals.discount.toFixed(2)"></span></span></div>
                    <div class="flex items-center justify-between text-ink-muted"><span>GST</span><span class="font-code">₹<span x-text="totals.tax.toFixed(2)"></span></span></div>
                    <div class="flex items-center justify-between pt-1 font-display text-lg font-semibold"><span>Total</span><span>₹<span x-text="totals.total.toFixed(2)"></span></span></div>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium">Payment mode</label>
                    <select name="payment_mode" class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                        <option value="card">Card</option>
                    </select>
                </div>

                {{-- Customer: found by phone, or created from these details --}}
                <div class="space-y-3 rounded-lg border border-border p-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-medium">Customer</p>
                        <button type="button" x-show="mode === 'phone'" @click="mode = 'walk_in'" class="text-xs text-ink-muted underline hover:text-ink">No phone? Anonymous sale</button>
                        <button type="button" x-show="mode === 'walk_in'" x-cloak @click="mode = 'phone'; $nextTick(() => $refs.phone?.focus())" class="text-xs font-medium text-primary-600 underline">Add customer phone</button>
                    </div>

                    <template x-if="mode === 'phone'">
                        <div class="space-y-3">
                            <div class="relative">
                                <input
                                    type="tel" name="customer_phone" x-ref="phone" x-model="phone" inputmode="numeric"
                                    @input.debounce.350ms="lookup()" @keydown.enter.prevent="lookup()"
                                    placeholder="Customer mobile number"
                                    class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
                                >
                                <span x-show="status === 'searching'" class="absolute right-3 top-2.5 text-xs text-ink-muted">Checking...</span>
                            </div>

                            <p x-show="status === 'invalid'" class="text-xs text-danger-600">Enter a 10-digit mobile number (starting 6-9).</p>

                            <template x-if="status === 'found'">
                                <div class="rounded-lg border px-3 py-2.5 text-sm" :class="customer.disabled ? 'border-danger-500/30 bg-danger-50' : 'border-success-200 bg-success-50'">
                                    <input type="hidden" name="customer_id" :value="customer.id">
                                    <p class="font-semibold" x-text="customer.name"></p>
                                    <p class="text-xs text-ink-muted">
                                        Existing customer &middot; <span x-text="customer.orders_count"></span> orders<span x-show="customer.orders_here !== null">, <span x-text="customer.orders_here"></span> here</span><span x-show="customer.last_order_at"> &middot; last <span x-text="customer.last_order_at"></span></span>
                                    </p>
                                    <p x-show="customer.email" class="text-xs text-ink-muted" x-text="customer.email"></p>
                                    <p x-show="customer.disabled" class="mt-1 text-xs font-medium text-danger-600">This account is disabled - it can't be sold to.</p>
                                </div>
                            </template>

                            <template x-if="status === 'new'">
                                <div class="space-y-2 rounded-lg border border-honey-500/30 bg-honey-50 p-3">
                                    <p class="text-xs font-medium text-honey-700">New customer - no account with this number yet. It will be created with this sale.</p>
                                    <input type="text" name="new_customer_name" x-model="newName" placeholder="Customer name *" class="w-full rounded-lg border border-border bg-canvas-raised px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                                    <input type="email" name="new_customer_email" placeholder="Email (optional)" value="{{ old('new_customer_email') }}" class="w-full rounded-lg border border-border bg-canvas-raised px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="mode === 'walk_in'">
                        <div class="space-y-1.5">
                            <p class="text-xs text-ink-muted">Recorded as an anonymous walk-in - it won't appear in any customer's history.</p>
                            <input type="text" name="walk_in_name" placeholder="Name for the bill (optional)" class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        </div>
                    </template>
                </div>

                <div x-show="hasPrescriptionItem" x-cloak class="rounded-lg border border-honey-500/30 bg-honey-50 p-3">
                    <p class="mb-2 text-xs font-medium text-honey-600">
                        This sale includes a prescription medicine
                        <template x-if="!isPharmacist"><span> - only a {{ $isAdminCounter ? 'Super Admin' : 'pharmacist' }} can complete it.</span></template>
                    </p>
                    <input
                        type="text" name="prescription_note"
                        placeholder="Doctor / registration reference"
                        class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
                    >
                </div>

                <p x-show="cart.length > 0 && !customerReady" x-cloak class="text-center text-xs text-ink-muted" x-text="customerHint"></p>

                <button
                    type="submit"
                    :disabled="!canSubmit"
                    :class="{ 'opacity-40 cursor-not-allowed': !canSubmit }"
                    class="w-full rounded-lg bg-primary-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-600"
                >
                    <span x-text="status === 'new' && mode === 'phone' ? 'Create customer & complete sale' : 'Complete sale'"></span>
                </button>
            </form>
        </div>
    </div>

    <script>
        function posSale(catalog, isPharmacist, lookupUrl, initialPhone) {
            return {
                catalog,
                isPharmacist,
                search: '',
                cart: [],
                // Checkout customer: 'phone' (find or create by number) or 'walk_in' (anonymous).
                mode: 'phone',
                phone: initialPhone || '',
                status: 'idle', // idle | searching | invalid | found | new
                customer: null,
                newName: @js(old('new_customer_name', '')),
                lookupSeq: 0,
                init() {
                    if (this.phone) this.lookup();
                },
                async lookup() {
                    const digits = this.phone.replace(/\D/g, '');
                    this.customer = null;
                    if (digits.length < 10) { this.status = digits.length ? 'invalid' : 'idle'; return; }
                    this.status = 'searching';
                    const seq = ++this.lookupSeq;
                    try {
                        const res = await fetch(lookupUrl + '?phone=' + encodeURIComponent(this.phone), { headers: { Accept: 'application/json' } });
                        const data = await res.json();
                        if (seq !== this.lookupSeq) return; // a newer lookup is in flight
                        if (!data.valid) { this.status = 'invalid'; return; }
                        if (data.found) {
                            this.customer = { ...data.customer, disabled: data.disabled };
                            this.status = 'found';
                        } else {
                            this.status = 'new';
                        }
                    } catch (e) {
                        if (seq === this.lookupSeq) this.status = 'idle';
                    }
                },
                get customerReady() {
                    if (this.mode === 'walk_in') return true;
                    if (this.status === 'found') return !this.customer.disabled;
                    if (this.status === 'new') return this.newName.trim().length > 0;
                    return false;
                },
                get customerHint() {
                    if (this.status === 'searching') return 'Checking the number...';
                    if (this.status === 'new') return "Enter the new customer's name.";
                    if (this.status === 'found' && this.customer.disabled) return 'Pick another customer, or make it an anonymous sale.';
                    return "Enter the customer's mobile number, or choose an anonymous sale.";
                },
                get canSubmit() {
                    return this.cart.length > 0 && this.cart.every(item => !this.line(item).error) && this.customerReady && !(this.hasPrescriptionItem && !this.isPharmacist);
                },
                get filteredProducts() {
                    const q = this.search.trim().toLowerCase();
                    if (!q) return this.catalog.slice(0, 12);
                    return this.catalog.filter(p =>
                        p.name.toLowerCase().includes(q) || (p.barcode && p.barcode.toLowerCase() === q)
                    ).slice(0, 12);
                },
                // Same sums as LinePricing on the server: the discount comes
                // off the line, GST is charged on what's left.
                line(item) {
                    const round = n => Math.round((n + Number.EPSILON) * 100) / 100;
                    const gross = round(item.price * (item.quantity || 0));
                    const value = parseFloat(item.discount_value) || 0;
                    let discount = 0, error = null;
                    if (value < 0) error = "A discount can't be negative.";
                    else if (item.discount_type === 'percent') {
                        if (value > 100) error = "The discount can't be more than 100%.";
                        else discount = round(gross * value / 100);
                    } else if (value > gross) error = `The discount is more than the line (₹${gross.toFixed(2)}).`;
                    else discount = round(value);
                    const tax = round((gross - discount) * item.tax / 100);
                    return { gross, discount, tax, total: round(gross - discount + tax), error };
                },
                get totals() {
                    return this.cart.reduce((sum, item) => {
                        const line = this.line(item);
                        for (const key of ['gross', 'discount', 'tax', 'total']) sum[key] += line[key];
                        return sum;
                    }, { gross: 0, discount: 0, tax: 0, total: 0 });
                },
                get hasPrescriptionItem() {
                    return this.cart.some(item => item.prescription_required);
                },
                addToCart(product) {
                    const existing = this.cart.find(item => item.id === product.id);
                    if (existing) {
                        if (existing.quantity < product.available) existing.quantity++;
                        return;
                    }
                    this.cart.push({ ...product, quantity: 1, discount_type: 'percent', discount_value: '' });
                    // A scanned barcode should clear the search box so the
                    // next scan starts from an empty field, not a stale query.
                    this.search = '';
                },
            };
        }
    </script>
</x-layouts.app>
