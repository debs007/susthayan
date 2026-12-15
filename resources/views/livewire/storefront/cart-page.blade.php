<div class="mx-auto max-w-4xl px-6 py-10">
    <span class="sf-eyebrow">Checkout in two steps</span>
    <h1 class="mt-1 font-display text-3xl font-medium text-forest">Your cart</h1>

    @if (! $cart || $cart->items->isEmpty())
        <div class="sf-glass mx-auto mt-8 flex max-w-md flex-col items-center rounded-3xl border px-6 py-16 text-center">
            <span class="sf-float flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-leaf-100 to-mint/70 text-leaf-700">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"><path d="M3 4h2l2.4 12.2a2 2 0 0 0 2 1.6h7.2a2 2 0 0 0 2-1.6L20 8H6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /><circle cx="9.5" cy="20" r="1.3" fill="currentColor" /><circle cx="17" cy="20" r="1.3" fill="currentColor" /></svg>
            </span>
            <p class="mt-4 font-display text-xl font-medium text-ink">Your cart is empty</p>
            <p class="mt-2 text-sm text-ink-soft">Add some medicines or health products to get started.</p>
            <a href="{{ route('storefront.categories') }}" wire:navigate class="mt-6 rounded-full bg-brand px-7 py-3.5 text-base font-semibold text-white">Start shopping</a>
        </div>
    @else
        @php
            $lines = $cart->items->map(function ($item) use ($cart) {
                $price = $item->product->priceFor($cart->franchise_id);
                return (object) [
                    'item' => $item,
                    'unitPrice' => $price?->selling_price,
                    'lineTotal' => $price ? round($price->selling_price * $item->quantity, 2) : null,
                ];
            });
            $subtotal = $lines->sum(fn ($l) => (float) ($l->lineTotal ?? 0));
            $discount = $cart->couponDiscountAmount();
        @endphp

        @if ($cart->requiresPrescription())
            <p class="mt-4 flex items-center gap-2 rounded-xl border border-warning/20 bg-warning/10 px-4 py-3 text-sm text-warning">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none"><path d="M12 8v5m0 3h.01M10.3 3.9 2.4 17.6A2 2 0 0 0 4.1 20.6h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                One or more items need a prescription - you'll be asked to upload one at checkout.
            </p>
        @endif

        <div class="sf-reveal mt-6 divide-y divide-line rounded-2xl border border-line bg-surface">
            @foreach ($lines as $line)
                {{-- wire:transition: a removed line folds away smoothly (view transitions) instead of vanishing --}}
                <div class="flex items-center gap-4 p-4 transition-colors hover:bg-white/50" wire:key="cart-line-{{ $line->item->id }}" wire:transition>
                    <a href="{{ route('storefront.products.show', $line->item->product) }}" wire:navigate class="sf-well flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-1.5 shadow-sm ring-1 ring-line">
                        @if ($line->item->product->image_url)
                            <img src="{{ $line->item->product->image_url }}" alt="" class="sf-fade h-full w-full object-contain" loading="lazy">
                        @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-ink">{{ $line->item->product->name }}</p>
                        @if ($line->item->product->prescription_required)
                            <p class="text-xs text-warning">Prescription required</p>
                        @endif
                        <p class="mt-1 text-sm text-ink-soft">
                            {{ $line->unitPrice ? '₹'.$line->unitPrice.' each' : 'Price unavailable' }}
                        </p>
                    </div>

                    {{-- Stepper: the number pinches on every change --}}
                    <div class="flex items-center gap-1 rounded-full border border-white/90 bg-white/70 p-1 shadow-inner shadow-forest/5">
                        <button wire:click="updateQuantity({{ $line->item->id }}, {{ $line->item->quantity - 1 }})" class="sf-press flex h-7 w-7 items-center justify-center rounded-full text-ink-soft transition hover:bg-leaf-50 hover:text-brand" aria-label="Decrease quantity">&minus;</button>
                        <span class="sf-pinch w-6 text-center text-sm font-semibold" wire:key="qty-{{ $line->item->id }}-{{ $line->item->quantity }}">{{ $line->item->quantity }}</span>
                        <button wire:click="updateQuantity({{ $line->item->id }}, {{ $line->item->quantity + 1 }})" class="sf-press flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-br from-leaf-400 to-brand text-white shadow-sm transition hover:brightness-110" aria-label="Increase quantity">+</button>
                    </div>

                    <p class="w-20 text-right font-display text-base font-semibold text-forest">
                        {{ $line->lineTotal ? '₹'.$line->lineTotal : '—' }}
                    </p>

                    <button wire:click="removeItem({{ $line->item->id }})" class="sf-press flex h-8 w-8 items-center justify-center rounded-full text-ink-faint transition hover:bg-danger/10 hover:text-danger" aria-label="Remove item">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"><path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                </div>
            @endforeach
        </div>

        <div class="mt-6 rounded-2xl border border-line bg-surface p-5">
            @if ($cart->coupon)
                <div class="flex items-center justify-between">
                    <p class="text-sm">
                        <span class="sf-chip sf-chip-lime mr-1">{{ $cart->coupon->code }}</span> applied - you saved <span class="font-semibold text-forest">₹{{ $discount }}</span>
                    </p>
                    <button wire:click="removeCoupon" class="text-sm text-ink-soft hover:text-danger">Remove</button>
                </div>
            @else
                <form wire:submit="applyCoupon" class="flex gap-3">
                    <input wire:model="couponCode" type="text" placeholder="Have a coupon code?" class="flex-1 rounded-full border border-line px-4 py-2 text-sm uppercase tracking-wider outline-none placeholder:normal-case placeholder:tracking-normal focus:border-leaf-300">
                    <button type="submit" class="rounded-full border border-line px-5 py-2 text-sm font-medium text-ink hover:border-brand hover:text-brand">Apply</button>
                </form>
                @if ($couponError)
                    <p class="mt-2 text-sm text-danger">{{ $couponError }}</p>
                @endif
            @endif
        </div>

        <div class="mt-6 space-y-2 rounded-2xl border border-line bg-surface p-5">
            <div class="flex justify-between text-sm"><span class="text-ink-soft">Subtotal</span><span>₹{{ number_format($subtotal, 2) }}</span></div>
            @if ($cart->coupon)
                <div class="flex justify-between text-sm text-success"><span>Coupon discount</span><span>-₹{{ $discount }}</span></div>
            @endif
            <div class="flex items-baseline justify-between border-t border-line pt-2 text-base font-semibold">
                <span>Total</span><span class="font-display text-2xl text-forest" wire:key="cart-total-{{ max(0, $subtotal - $discount) }}" data-count-to="{{ number_format(max(0, $subtotal - $discount), 2, '.', '') }}" data-count-prefix="₹" data-count-key="cart-total">₹{{ number_format(max(0, $subtotal - $discount), 2) }}</span>
            </div>
        </div>

        <a href="{{ route('storefront.checkout') }}" wire:navigate class="mt-6 block w-full rounded-full bg-brand px-7 py-3.5 text-center text-base font-semibold text-white">
            Proceed to Checkout
        </a>
    @endif
</div>
