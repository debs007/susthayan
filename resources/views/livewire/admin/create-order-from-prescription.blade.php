@php
    $unlimited = \App\Services\Inventory\StockService::UNLIMITED;
    $stockLabel = fn (?int $available) => $available === null ? null : ($available >= $unlimited ? 'Always in stock' : $available.' in stock');
@endphp

<div>
    <a href="{{ route($backRoute) }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to prescriptions
    </a>

    <div class="mb-6 grid gap-4 lg:grid-cols-[1fr_18rem]">
        <div class="rounded-xl border border-border bg-canvas-raised p-5">
            <h1 class="font-display text-lg font-semibold">Create order from <span class="hl">prescription</span></h1>
            <p class="mt-1 text-sm text-ink-muted">
                {{ $prescription->user->name }} &bull; +91 {{ $prescription->user->mobile }} &bull;
                approved {{ $prescription->verified_at?->format('d M Y') }}
            </p>
            @if ($prescription->address)
                <p class="mt-2 text-xs text-ink-muted">
                    Customer asked for delivery to <span class="font-medium text-ink">{{ $prescription->address->line1 }}, {{ $prescription->address->city }} {{ $prescription->address->pincode }}</span>
                    @if ($prescription->order_request_pending && $prescription->order_requested_at)
                        &bull; requested {{ $prescription->order_requested_at->diffForHumans() }}
                    @endif
                </p>
            @endif
            @if ($isAdmin && ! $prescription->order_request_pending)
                <p class="mt-2 text-xs text-ink-muted">The customer isn't waiting for an order right now - you're creating this one for them.</p>
            @elseif ($isAdmin && $prescription->franchise)
                <p class="mt-2 text-xs text-ink-muted">This request was sent to <span class="font-medium text-ink">{{ $prescription->franchise->name }}</span>. Creating the order here answers it from head office instead.</p>
            @endif
            @if ($prescription->orders->isNotEmpty())
                <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                    Already ordered from this prescription:
                    @foreach ($prescription->orders->take(5) as $made)
                        <a href="{{ route($isAdmin ? 'admin.orders.show' : 'franchise.orders.show', $made->id) }}" target="_blank" class="font-semibold text-primary-700 hover:underline">#{{ $made->id }}</a><span>({{ $made->created_at->format('d M Y') }})</span>
                    @endforeach
                    @if ($prescription->orders->count() > 5) <span>and {{ $prescription->orders->count() - 5 }} earlier</span> @endif
                </p>
            @endif
            <a href="{{ route($isAdmin ? 'admin.prescriptions.show' : 'franchise.prescriptions.file', $prescription) }}" target="_blank" class="mt-3 inline-flex text-xs font-semibold text-primary-600 hover:text-primary-700">Open prescription file &rarr;</a>
        </div>

        <div class="rounded-xl border border-border bg-canvas-raised p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Fulfilled from</p>
            <p class="mt-1 font-display font-semibold">{{ $fulfiller?->name ?? 'Head office' }}</p>
            @if ($stockLimited)
                <span class="badge badge-amber mt-2">Limited to current stock</span>
            @elseif ($fulfiller?->isSuper())
                <span class="badge badge-lime mt-2">Always in stock</span>
            @else
                <span class="badge badge-mint mt-2">Shortages shown, never blocked</span>
            @endif
        </div>
    </div>

    @if ($errorMessage)
        <div class="mb-6 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-2.5 text-sm text-danger-600">{{ $errorMessage }}</div>
    @endif

    <div class="rounded-xl border border-border bg-canvas-raised p-5">
        <h2 class="mb-3 font-display font-semibold">Items</h2>

        <div class="list-rise space-y-3">
            @foreach ($lines as $index => $line)
                @php
                    $isShort = $line['product_id'] && $line['available'] !== null && $line['available'] < $unlimited && (int) $line['quantity'] > $line['available'];
                @endphp
                <div class="rounded-lg border p-3 {{ $isShort ? 'border-danger-500/40 bg-danger-50/40' : 'border-border' }}" wire:key="rx-line-{{ $index }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1">
                            @if ($line['medicine_name'])
                                <p class="text-xs text-ink-muted">Transcribed: {{ $line['medicine_name'] }}</p>
                            @endif

                            @if ($line['product_id'])
                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="badge badge-emerald">{{ $line['product_name'] }}</span>
                                    @if ($label = $stockLabel($line['available']))
                                        <span class="badge {{ $isShort ? 'badge-red' : ($line['available'] >= $unlimited ? 'badge-lime' : 'badge-sage') }}">
                                            {{ $isShort ? 'Short by '.((int) $line['quantity'] - $line['available']).' · '.$label : $label }}
                                        </span>
                                    @endif
                                    <button type="button" wire:click="clearProduct({{ $index }})" class="text-xs text-ink-muted hover:text-ink">Change</button>
                                </div>
                            @else
                                <div class="relative mt-1">
                                    <input
                                        type="text"
                                        wire:model="lines.{{ $index }}.product_search"
                                        wire:keyup.debounce.300ms="searchProduct({{ $index }})"
                                        placeholder="Search for a product to match..."
                                        class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
                                    >
                                    @if (! empty($line['results']))
                                        <div class="glass glass-pop absolute z-10 mt-1 w-full rounded-lg border py-1">
                                            @foreach ($line['results'] as $result)
                                                @php $out = $stockLimited && $result['available'] <= 0; @endphp
                                                <button
                                                    type="button"
                                                    wire:click="selectProduct({{ $index }}, {{ $result['id'] }})"
                                                    @disabled($out)
                                                    class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm {{ $out ? 'cursor-not-allowed opacity-50' : 'hover:bg-primary-50/70' }}"
                                                >
                                                    <span>{{ $result['name'] }}</span>
                                                    <span class="badge {{ $result['available'] >= $unlimited ? 'badge-lime' : ($result['available'] > 0 ? 'badge-sage' : 'badge-red') }}">
                                                        {{ $result['available'] > 0 ? $stockLabel($result['available']) : 'Out of stock' }}
                                                    </span>
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="w-20">
                            <label class="mb-1 block text-xs text-ink-muted">Qty</label>
                            <input
                                type="number"
                                min="1"
                                @if ($stockLimited && $line['product_id'] && $line['available'] !== null) max="{{ $line['available'] }}" @endif
                                wire:model.live.debounce.400ms="lines.{{ $index }}.quantity"
                                class="w-full rounded-lg border border-border px-2 py-1.5 text-sm focus:border-primary-500 focus:outline-none"
                            >
                        </div>

                        @if (count($lines) > 1)
                            <button type="button" wire:click="removeLine({{ $index }})" class="mt-5 text-ink-muted hover:text-danger-500">
                                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M6 6l12 12M6 18L18 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            </button>
                        @endif
                    </div>

                    @if ($line['product_id'])
                        @if ($priced[$index])
                            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-border pt-3 text-xs">
                                <span class="font-code text-ink-muted">₹{{ number_format($line['price'], 2) }} each &middot; GST {{ rtrim(rtrim(number_format($line['tax'], 2), '0'), '.') }}%</span>
                                <x-portal.discount-input :index="$index" />
                                <span class="ml-auto font-code text-sm">
                                    @if ($priced[$index]['discount'] > 0)
                                        <span class="mr-1 text-xs text-success-600">-₹{{ number_format($priced[$index]['discount'], 2) }}</span>
                                    @endif
                                    ₹{{ number_format($priced[$index]['total'], 2) }}
                                </span>
                            </div>
                            @if ($priced[$index]['error'])
                                <p class="mt-1.5 text-xs text-danger-600">{{ $priced[$index]['error'] }}</p>
                            @endif
                        @else
                            <p class="mt-2 text-xs text-danger-600">No price is set for this product yet, so it can't be ordered.</p>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        <button type="button" wire:click="addLine" class="mt-3 text-sm font-medium text-primary-500 hover:text-primary-600">+ Add another line</button>

        @php
            $shortLines = collect($lines)->filter(fn ($l) => $l['product_id'] && $l['available'] !== null && $l['available'] < $unlimited && (int) $l['quantity'] > $l['available']);
        @endphp
        @if ($shortLines->isNotEmpty())
            <div class="mt-4 rounded-lg border px-4 py-3 text-sm {{ $stockLimited ? 'border-danger-500/30 bg-danger-50 text-danger-600' : 'border-warning-500/30 bg-warning-50 text-warning-600' }}">
                <p class="font-medium">
                    {{ $shortLines->count() }} {{ Str::plural('medicine', $shortLines->count()) }} short:
                    {{ $shortLines->map(fn ($l) => $l['product_name'].' ('.((int) $l['quantity'] - $l['available']).' short)')->join(', ') }}
                </p>
                <p class="mt-0.5 text-xs">
                    {{ $stockLimited ? 'Your store can only order what it has in stock - lower the quantity or raise a purchase order first.' : 'You can still create the order - restock the short medicines before it ships.' }}
                </p>
            </div>
        @endif
    </div>

    <div class="mt-6 rounded-xl border border-border bg-canvas-raised p-5">
        <h2 class="mb-3 font-display font-semibold">Fulfillment</h2>
        <div class="flex items-center gap-4">
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" wire:model.live="fulfillmentType" value="pickup"> Pickup
            </label>
            <label class="flex items-center gap-2 text-sm">
                <input type="radio" wire:model.live="fulfillmentType" value="delivery"> Delivery
            </label>
        </div>

        @if ($fulfillmentType === 'delivery')
            <div class="mt-3">
                <label class="mb-1 block text-xs text-ink-muted">Delivery address</label>
                <select wire:model.live="selectedAddressOption" class="w-full max-w-md rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    @foreach ($prescription->user->addresses as $address)
                        <option value="{{ $address->id }}">
                            {{ $address->label ? $address->label.' - ' : '' }}{{ $address->line1 }}, {{ $address->city }} {{ $address->pincode }}{{ (int) $address->id === (int) $prescription->address_id ? ' (customer\'s choice)' : '' }}
                        </option>
                    @endforeach
                    <option value="new">+ Add a new address</option>
                </select>
            </div>

            @if ($selectedAddressOption === 'new')
                <div class="mt-3 grid max-w-md gap-2">
                    <input type="text" wire:model="newAddressLabel" placeholder="Label (Home, Work - optional)" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    <input type="text" wire:model="newAddressLine1" placeholder="Address line 1" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    <input type="text" wire:model="newAddressLine2" placeholder="Address line 2 (optional)" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" wire:model="newAddressCity" placeholder="City" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        <input type="text" wire:model="newAddressState" placeholder="State" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                        <input type="text" wire:model="newAddressPincode" placeholder="Pincode" class="rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none">
                    </div>
                </div>
            @endif
        @endif
    </div>

    @if ($totals['total'] > 0 || $totals['discount'] > 0)
        <dl class="mt-6 max-w-sm space-y-1 rounded-xl border border-border bg-canvas-raised p-5 text-sm">
            <div class="flex justify-between"><dt class="text-ink-muted">Subtotal</dt><dd class="font-code">₹{{ number_format($totals['gross'], 2) }}</dd></div>
            @if ($totals['discount'] > 0)
                <div class="flex justify-between text-success-600"><dt>Discount</dt><dd class="font-code">-₹{{ number_format($totals['discount'], 2) }}</dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-ink-muted">GST</dt><dd class="font-code">₹{{ number_format($totals['tax'], 2) }}</dd></div>
            <div class="flex justify-between pt-1 font-display text-lg font-semibold"><dt>Total</dt><dd>₹{{ number_format($totals['total'], 2) }}</dd></div>
        </dl>
    @endif

    <button wire:click="submit" wire:loading.attr="disabled" wire:target="submit" class="mt-6 rounded-lg bg-primary-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-primary-600">
        <span wire:loading.remove wire:target="submit">Create order</span>
        <span wire:loading wire:target="submit">Creating&hellip;</span>
    </button>
</div>
