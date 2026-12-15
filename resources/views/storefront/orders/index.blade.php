<x-layouts.storefront title="Your Orders - Susthayan">
    <div class="mx-auto max-w-4xl px-6 py-10">
        <span class="sf-eyebrow">History</span>
        <h1 class="mt-1 font-display text-3xl font-medium text-forest">Your orders</h1>

        @if ($orders->isEmpty())
            <div class="sf-glass mt-10 flex flex-col items-center rounded-3xl border px-6 py-14 text-center">
                <span class="sf-float flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-leaf-100 to-mint/70 text-leaf-700">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none"><path d="M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
                <p class="mt-4 text-sm text-ink-soft">You haven't placed any orders yet.</p>
                <a href="{{ route('storefront.categories') }}" wire:navigate class="mt-5 inline-block rounded-full bg-brand px-6 py-3 text-sm font-semibold text-white">Start shopping</a>
            </div>
        @else
            <div class="sf-reveal mt-6 space-y-4">
                @foreach ($orders as $order)
                    @php
                        $statusTone = match ($order->status->value) {
                            'delivered', 'picked_up' => 'sf-chip-green',
                            'cancelled', 'refunded' => 'sf-chip-red',
                            'pending_payment' => 'sf-chip-amber',
                            default => 'sf-chip-lime',
                        };
                    @endphp
                    <div class="sf-card rounded-2xl border border-line bg-surface p-5">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-display text-base font-semibold text-ink">Order #{{ $order->id }}</p>
                                <p class="text-xs text-ink-faint">{{ ucfirst(str_replace('_', ' ', $order->order_type)) }} &bull; {{ $order->created_at->format('d M Y, h:i A') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-display text-lg font-semibold text-forest">₹{{ number_format($order->total_amount, 2) }}</p>
                                <span class="sf-chip sf-dot {{ $statusTone }} mt-1">{{ ucfirst(str_replace('_', ' ', $order->status->value)) }}</span>
                                @if ($order->invoice)
                                    <a href="{{ route('storefront.orders.invoice', $order) }}" class="mt-1.5 block text-xs font-semibold text-brand hover:underline">Download invoice</a>
                                @endif
                            </div>
                        </div>

                        @if ($order->order_type === 'product' && $order->items->isNotEmpty())
                            <div class="mt-3 border-t border-line pt-3 text-sm text-ink-soft">
                                {{ $order->items->pluck('product.name')->filter()->join(', ') }}
                            </div>
                        @elseif ($order->order_type === 'lab_test' && $order->labTestBooking)
                            <div class="mt-3 border-t border-line pt-3 text-sm text-ink-soft">
                                {{ $order->labTestBooking->labTest->name ?? 'Lab test' }} &bull; {{ $order->labTestBooking->scheduled_date->format('d M Y') }}
                            </div>
                        @elseif ($order->order_type === 'appointment' && $order->appointmentBooking)
                            <div class="mt-3 border-t border-line pt-3 text-sm text-ink-soft">
                                Dr. {{ $order->appointmentBooking->doctor->name ?? '' }} &bull; {{ $order->appointmentBooking->scheduled_date->format('d M Y') }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
</x-layouts.storefront>
