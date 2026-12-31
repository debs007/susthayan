<div>
    <a href="{{ route('admin.orders.index') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to orders
    </a>

    <x-portal.page-header
        title="Create a delivery order"
        highlight="delivery order"
        subtitle="For orders taken over the phone or WhatsApp. It's routed to the store serving the delivery pincode (or the one you pick), which prepares and delivers it like any app order."
    />

    @if ($errorMessage)
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $errorMessage }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- 1. Customer --}}
            <section class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold"><span class="text-ink-muted">1.</span> Customer</h2>

                @if ($customer)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-success-200 bg-success-50 px-4 py-3">
                        <div>
                            <p class="font-semibold">{{ $customer->name }}</p>
                            <p class="text-xs text-ink-muted">+91 {{ $customer->mobile }}@if ($customer->email) &middot; {{ $customer->email }}@endif &middot; {{ $customer->orders()->count() }} orders so far</p>
                            @unless ($customer->is_active)
                                <p class="mt-1 text-xs font-medium text-danger-600">This account is disabled.</p>
                            @endunless
                        </div>
                        <div class="flex gap-3 text-xs">
                            <a href="{{ route('admin.customers.show', $customer) }}" target="_blank" class="font-semibold text-primary-600 hover:text-primary-700">Profile ↗</a>
                            <button type="button" wire:click="changeCustomer" class="text-ink-muted hover:text-ink">Change</button>
                        </div>
                    </div>
                @else
                    <div class="max-w-sm">
                        <label class="mb-1 block text-xs font-medium text-ink-muted">Mobile number</label>
                        <input type="tel" inputmode="numeric" wire:model.live.debounce.400ms="phone" wire:keydown.enter="lookupCustomer" placeholder="10-digit mobile" autofocus class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        <p wire:loading wire:target="phone,lookupCustomer" class="mt-1 text-xs text-ink-muted">Checking&hellip;</p>
                        @if ($lookupStatus === 'invalid')
                            <p class="mt-1 text-xs text-danger-600">Enter a 10-digit Indian mobile number (starting 6-9).</p>
                        @endif
                    </div>

                    @if ($lookupStatus === 'new')
                        <div class="mt-4 rounded-lg border border-honey-500/30 bg-honey-50 p-4">
                            <p class="mb-3 text-xs font-medium text-honey-700">No account with this number - a customer account will be created with this order.</p>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <input type="text" wire:model.live.debounce.300ms="newName" placeholder="Customer name *" class="rounded-lg border border-border bg-canvas-raised px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                                <input type="email" wire:model="newEmail" placeholder="Email (optional)" class="rounded-lg border border-border bg-canvas-raised px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                            </div>
                        </div>
                    @endif
                @endif
            </section>

            {{-- 2. Delivery address --}}
            <section class="rounded-xl border border-border bg-canvas-raised p-5 {{ $customer || $lookupStatus === 'new' ? '' : 'pointer-events-none opacity-50' }}">
                <h2 class="mb-3 font-display font-semibold"><span class="text-ink-muted">2.</span> Delivery address</h2>

                @if ($customer && $customer->addresses->isNotEmpty())
                    <select wire:model.live="selectedAddressOption" class="w-full max-w-xl rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        @foreach ($customer->addresses as $address)
                            <option value="{{ $address->id }}">{{ $address->label ? $address->label.' - ' : '' }}{{ $address->line1 }}{{ $address->line2 ? ', '.$address->line2 : '' }}, {{ $address->city }} {{ $address->pincode }}</option>
                        @endforeach
                        <option value="new">+ Add a new address</option>
                    </select>
                @endif

                @if (! $customer || $customer->addresses->isEmpty() || $selectedAddressOption === 'new')
                    <div class="mt-3 grid max-w-xl gap-3">
                        <div class="grid gap-3 sm:grid-cols-3">
                            <input type="text" wire:model="newAddressLabel" placeholder="Label (Home, Work)" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                            <input type="text" wire:model="newAddressLine1" placeholder="House / street *" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none sm:col-span-2">
                        </div>
                        <input type="text" wire:model="newAddressLine2" placeholder="Area / landmark" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        <div class="grid grid-cols-3 gap-3">
                            <input type="text" wire:model="newAddressCity" placeholder="City *" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                            <input type="text" wire:model="newAddressState" placeholder="State *" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                            <input type="text" inputmode="numeric" maxlength="6" wire:model.live.debounce.500ms="newAddressPincode" placeholder="Pincode *" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        </div>
                    </div>
                @endif
            </section>

            {{-- 3. Products --}}
            <section class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold"><span class="text-ink-muted">3.</span> Products</h2>

                <div class="relative">
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search the catalogue by name or scan a barcode..." class="w-full rounded-lg border border-border px-3 py-2.5 text-sm focus:border-primary-500 focus:outline-none">
                    @if ($results)
                        <div class="glass glass-pop absolute z-10 mt-1 w-full rounded-lg border py-1">
                            @foreach ($results as $result)
                                <button type="button" wire:click="addProduct({{ $result['id'] }})" @disabled($result['price'] === null) class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm {{ $result['price'] === null ? 'cursor-not-allowed opacity-50' : 'hover:bg-primary-50/70' }}">
                                    <span>
                                        {{ $result['name'] }}
                                        @if ($result['rx']) <span class="ml-1 rounded-full bg-honey-50 px-1.5 py-0.5 text-[10px] font-medium uppercase text-honey-600">Rx</span> @endif
                                        @if ($result['manufacturer']) <span class="block text-xs text-ink-muted">{{ $result['manufacturer'] }}</span> @endif
                                    </span>
                                    <span class="font-code text-xs">{{ $result['price'] !== null ? '₹'.number_format($result['price'], 2) : 'No price' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-4 divide-y divide-border">
                    @forelse ($pricedLines as $index => $line)
                        @php $short = $line['available'] !== null && $line['available'] < $unlimited && $line['quantity'] > $line['available']; @endphp
                        <div class="flex flex-wrap items-center gap-3 py-3" wire:key="line-{{ $line['product_id'] }}">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium">
                                    {{ $line['name'] }}
                                    @if ($line['rx']) <span class="ml-1 rounded-full bg-honey-50 px-1.5 py-0.5 text-[10px] font-medium uppercase text-honey-600">Rx</span> @endif
                                </p>
                                <p class="font-code text-xs text-ink-muted">
                                    ₹{{ number_format($line['price'], 2) }} each @if ($line['mrp'] > $line['price']) <span class="line-through">₹{{ number_format($line['mrp'], 2) }}</span> @endif &middot; GST {{ rtrim(rtrim(number_format($line['tax'], 2), '0'), '.') }}%
                                    @if ($store && $line['available'] !== null)
                                        &middot; <span class="{{ $short ? 'text-danger-600' : '' }}">{{ $line['available'] >= $unlimited ? 'always in stock' : $line['available'].' in stock at '.$store->name }}</span>
                                    @endif
                                </p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                    <x-portal.discount-input :index="$index" />
                                    @if ($line['discount'] > 0)
                                        <span class="font-code text-xs text-success-600">-₹{{ number_format($line['discount'], 2) }}</span>
                                    @endif
                                    @if ($line['discount_error'])
                                        <span class="text-xs text-danger-600">{{ $line['discount_error'] }}</span>
                                    @endif
                                </div>
                            </div>
                            <input type="number" min="1" wire:model.live.debounce.400ms="lines.{{ $index }}.quantity" class="w-20 rounded-lg border border-border px-2 py-1.5 text-center text-sm focus:border-primary-500 focus:outline-none">
                            <p class="w-24 text-right font-code text-sm">₹{{ number_format($line['total'], 2) }}</p>
                            <button type="button" wire:click="removeLine({{ $index }})" class="text-ink-muted hover:text-danger-500" aria-label="Remove">
                                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M6 6l12 12M6 18L18 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            </button>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-ink-muted">Search above and pick products to add them.</p>
                    @endforelse
                </div>

                @if ($needsRx)
                    <div class="mt-4 rounded-lg border border-honey-500/30 bg-honey-50 p-3">
                        <label class="mb-1.5 block text-xs font-medium text-honey-700">Prescription medicines in this order - note the prescription (doctor / registration reference) *</label>
                        <input type="text" wire:model="prescriptionNote" placeholder="e.g. Dr. A. Sen, Reg. WBMC 12345, dated 28 Dec" class="w-full rounded-lg border border-border bg-canvas-raised px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    </div>
                @endif
            </section>
        </div>

        {{-- Summary --}}
        <aside class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <section class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold">Fulfilled by</h2>
                <select wire:model.live="fulfiller" class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    <option value="auto">Store serving the pincode (automatic)</option>
                    @foreach ($stores as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}{{ $option->type === \App\Models\Franchise::TYPE_HEAD_OFFICE ? ' (head office)' : ($option->type === \App\Models\Franchise::TYPE_SUPER ? ' (super)' : '') }}</option>
                    @endforeach
                </select>
                <p class="mt-2 text-xs text-ink-muted">
                    @if ($store)
                        Goes to <span class="font-medium text-ink">{{ $store->name }}</span>.
                        @if ($stockLimited && $pricedLines->contains(fn ($l) => $l['available'] !== null && $l['quantity'] > $l['available']))
                            <span class="text-danger-600">They're short on some items - they'll need to restock before dispatch.</span>
                        @endif
                    @elseif ($fulfiller === 'auto' && $pincode)
                        No active store covers {{ $pincode }} - the order will wait under "Awaiting assignment".
                    @elseif ($fulfiller === 'auto')
                        Picked from the delivery pincode.
                    @endif
                </p>
            </section>

            <section class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold">Payment</h2>
                <div class="space-y-2 text-sm">
                    @foreach (['cod' => 'Cash on delivery', 'upi' => 'Paid by UPI', 'card' => 'Paid by card', 'netbanking' => 'Paid by bank transfer', 'pos_cash' => 'Paid in cash already'] as $value => $label)
                        <label class="flex items-center gap-2">
                            <input type="radio" wire:model.live="paymentMode" value="{{ $value }}"> {{ $label }}
                        </label>
                    @endforeach
                </div>
                @if ($paymentMode !== 'cod')
                    <input type="text" wire:model="paymentReference" placeholder="Transaction / reference no. (optional)" class="mt-3 w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                @else
                    <p class="mt-2 text-xs text-ink-muted">Marked paid when the order is delivered.</p>
                @endif

                <dl class="mt-4 space-y-1 border-t border-border pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-muted">Subtotal</dt><dd class="font-code">₹{{ number_format($subtotal, 2) }}</dd></div>
                    @if ($discount > 0)
                        <div class="flex justify-between text-success-600"><dt>Discount</dt><dd class="font-code">-₹{{ number_format($discount, 2) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-ink-muted">GST</dt><dd class="font-code">₹{{ number_format($tax, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-muted">Delivery</dt><dd class="font-code">₹0.00</dd></div>
                    <div class="flex justify-between pt-1 font-display text-lg font-semibold"><dt>Total</dt><dd>₹{{ number_format($subtotal - $discount + $tax, 2) }}</dd></div>
                </dl>

                <button
                    type="button" wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                    @disabled(empty($lines) || (! $customer && ($lookupStatus !== 'new' || trim($newName) === '')))
                    class="mt-4 w-full rounded-lg bg-primary-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-600 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    <span wire:loading.remove wire:target="submit">{{ $customer ? 'Place order' : 'Create customer & place order' }}</span>
                    <span wire:loading wire:target="submit">Placing&hellip;</span>
                </button>
            </section>
        </aside>
    </div>
</div>
