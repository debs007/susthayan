<x-layouts.storefront title="Offers - Susthayan">
    <div class="mx-auto max-w-5xl px-6 py-10">
        <span class="sf-eyebrow">Save more</span>
        <h1 class="mt-1 font-display text-3xl font-medium text-forest">Today's <span class="sf-gradient-text">offers</span></h1>

        @if ($coupons->isEmpty())
            <p class="mt-6 text-sm text-ink-soft">No active offers right now - check back soon.</p>
        @else
            <div class="sf-reveal mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                @foreach ($coupons as $coupon)
                    {{-- A ticket: gradient stub on the left, perforation, details on the right --}}
                    <a href="{{ route('storefront.offers.products', $coupon) }}" wire:navigate class="group flex overflow-hidden rounded-2xl border border-line bg-surface hover:border-brand">
                        <div class="relative flex w-32 shrink-0 flex-col items-center justify-center bg-gradient-to-br from-leaf-400 via-brand to-forest p-4 text-center text-white">
                            <span class="font-display text-3xl font-semibold leading-none">{{ $coupon->discount_type === 'percentage' ? $coupon->discount_value.'%' : '₹'.$coupon->discount_value }}</span>
                            <span class="mt-1 text-[11px] font-bold uppercase tracking-[0.2em] text-mint">off</span>
                            <span class="absolute -right-2.5 -top-2.5 h-5 w-5 rounded-full bg-canvas" aria-hidden="true"></span>
                            <span class="absolute -bottom-2.5 -right-2.5 h-5 w-5 rounded-full bg-canvas" aria-hidden="true"></span>
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col border-l-2 border-dashed border-leaf-200 p-5">
                            <span class="font-code w-fit rounded-lg bg-gradient-to-r from-leaf-50 to-lime/30 px-3 py-1 text-sm font-bold tracking-wider text-forest ring-1 ring-leaf-200">{{ $coupon->code }}</span>
                            @if ($coupon->description)
                                <p class="mt-2.5 text-sm text-ink-soft">{{ $coupon->description }}</p>
                            @endif
                            <div class="mt-auto flex items-center justify-between pt-3">
                                @if ($coupon->valid_until)
                                    <p class="text-xs text-ink-faint">Valid until {{ $coupon->valid_until->format('d M Y') }}</p>
                                @else
                                    <span></span>
                                @endif
                                <span class="text-xs font-semibold text-brand transition-transform group-hover:translate-x-1">Shop &rarr;</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.storefront>
