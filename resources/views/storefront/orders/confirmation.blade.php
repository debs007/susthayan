<x-layouts.storefront title="Order Confirmed - Susthayan">
    <div class="mx-auto max-w-2xl px-6 py-16 text-center">
        {{-- Success: the badge pops in, the check draws itself, rings ripple
             out and a burst of green confetti flies off. --}}
        <div class="relative mx-auto h-20 w-20">
            <span class="sf-ring" aria-hidden="true"></span>
            <span class="sf-ring" style="animation-delay: 0.5s" aria-hidden="true"></span>
            <div class="sf-burst pointer-events-none absolute inset-0" aria-hidden="true">
                @foreach ([[-70, -40, '#C3EC7A'], [70, -50, '#8BE8BC'], [-55, 55, '#2A9A6C'], [60, 45, '#A7E3C8'], [0, -80, '#4FB886'], [-85, 5, '#0FA47A'], [85, 0, '#C3EC7A'], [10, 78, '#208060']] as $i => [$dx, $dy, $color])
                    <span style="--dx: {{ $dx }}px; --dy: {{ $dy }}px; background: {{ $color }}; animation-delay: {{ 0.25 + $i * 0.03 }}s"></span>
                @endforeach
            </div>
            <div class="sf-pop-in relative flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br from-lime via-leaf-500 to-forest shadow-2xl shadow-forest/40">
                <svg class="sf-check h-9 w-9 text-white" viewBox="0 0 24 24" fill="none"><path d="m5 13 5 5L20 7" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </div>
        </div>
        <h1 class="mt-8 font-display text-3xl font-medium text-forest">Order <span class="sf-gradient-text">confirmed</span></h1>
        <p class="mt-2 text-sm text-ink-soft">Order #{{ $order->id }} - we'll notify you as it's prepared and shipped.</p>

        <div class="mt-8 rounded-2xl border border-line bg-surface p-6 text-left">
            <div class="divide-y divide-line">
                @foreach ($order->items as $item)
                    <div class="flex justify-between py-2 text-sm">
                        <span class="text-ink-soft">{{ $item->product->name ?? 'Product' }} &times; {{ $item->quantity }}</span>
                        <span>₹{{ number_format($item->total_price, 2) }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 flex items-baseline justify-between border-t border-line pt-3 text-base font-semibold">
                <span>Total paid</span>
                <span class="font-display text-2xl text-forest" data-count-to="{{ number_format((float) $order->total_amount, 2, '.', '') }}" data-count-prefix="₹">₹{{ number_format($order->total_amount, 2) }}</span>
            </div>
        </div>

        <div class="mt-8 flex justify-center gap-3">
            <a href="{{ route('storefront.orders') }}" wire:navigate class="rounded-full border border-line px-6 py-3 text-sm font-medium text-ink hover:border-brand hover:text-brand">View your orders</a>
            <a href="{{ route('storefront.home') }}" wire:navigate class="rounded-full bg-brand px-6 py-3 text-sm font-semibold text-white">Continue shopping</a>
        </div>
    </div>
</x-layouts.storefront>
