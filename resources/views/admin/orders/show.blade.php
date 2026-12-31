<x-layouts.app title="Order #{{ $order->id }}">
    <a href="{{ route('admin.orders.index') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to Orders
    </a>

    <div class="mb-6 flex items-center justify-between rounded-xl border border-border bg-canvas-raised p-5">
        <div>
            <h1 class="font-display text-lg font-semibold">Order #{{ $order->id }}</h1>
            <p class="text-sm text-ink-muted">{{ ucfirst(str_replace('_', ' ', $order->order_type)) }} &bull; Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>
        </div>
        <div class="text-right">
            <p class="font-display text-lg font-semibold">₹{{ number_format($order->total_amount, 2) }}</p>
            <x-portal.status-badge :status="$order->status" class="mt-1" />
            @if ($order->invoice)
                <a href="{{ route('admin.orders.invoice', $order) }}" class="mt-2 inline-block text-xs font-medium text-primary-500 hover:underline">Download invoice</a>
            @endif
        </div>
    </div>

    @if (session('error'))
        <div class="mb-6 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div class="mb-6 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600">{{ session('success') }}</div>
    @endif

    <div class="mb-6 rounded-xl border border-border bg-canvas-raised p-5">
        <h2 class="mb-3 font-display font-semibold">Order status</h2>
        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex items-center gap-2">
            @csrf
            <select name="new_status" class="flex-1 rounded-lg border border-border px-3 py-2 text-sm">
                @foreach (\App\Services\Orders\OrderStatusService::STATUSES as $status)
                    <option value="{{ $status }}" @selected($order->status->value === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Update status</button>
        </form>
        <p class="mt-2 text-xs text-ink-muted">Move it to any status, forwards or back. Stock and cash-on-delivery follow: moving a shipped order back returns its stock to the shelf. "Refunded" only marks the order - it doesn't send money back.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            @if ($order->order_type === 'product' && $order->items->isNotEmpty())
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Items</h2>
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between border-b border-border py-2 text-sm last:border-0">
                            <div>
                                <p>{{ $item->product?->name ?? 'Product #'.$item->product_id }}</p>
                                <x-portal.line-discount :item="$item" />
                            </div>
                            <p class="text-right text-ink-muted">Qty: {{ $item->quantity }} &bull; ₹{{ number_format($item->unit_price, 2) }}</p>
                        </div>
                    @endforeach
                </div>
            @elseif ($order->order_type === 'lab_test' && $order->labTestBookings->isNotEmpty())
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Lab Test Details</h2>
                    @foreach ($order->labTestBookings as $booking)
                        <p class="font-medium">{{ $booking->labTest?->name ?? '—' }}</p>
                    @endforeach
                    {{-- Every test in one booking shares the same center, date, and status - shown once. --}}
                    <p class="text-sm text-ink-muted mt-2">{{ $order->labTestBookings->first()->labCenter?->name ?? '—' }}</p>
                    <p class="text-sm text-ink-muted">Scheduled: {{ $order->labTestBookings->first()->scheduled_date->format('d M Y') }} &bull; {{ ucfirst($order->labTestBookings->first()->status) }}</p>
                </div>
            @elseif ($order->order_type === 'lab_test' && $order->labTestBooking)
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Lab Test Details</h2>
                    <p class="font-medium">{{ $order->labTestBooking->labTest?->name ?? '—' }}</p>
                    <p class="text-sm text-ink-muted">{{ $order->labTestBooking->labCenter?->name ?? '—' }}</p>
                    <p class="text-sm text-ink-muted">Scheduled: {{ $order->labTestBooking->scheduled_date->format('d M Y') }} &bull; {{ ucfirst($order->labTestBooking->status) }}</p>
                </div>
            @elseif ($order->order_type === 'appointment' && $order->appointmentBooking)
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Appointment Details</h2>
                    <p class="font-medium">{{ $order->appointmentBooking->doctor?->name ?? '—' }}</p>
                    <p class="text-sm text-ink-muted">{{ $order->appointmentBooking->hospital?->name ?? '—' }}</p>
                    <p class="text-sm text-ink-muted">Scheduled: {{ $order->appointmentBooking->scheduled_date->format('d M Y') }} &bull; {{ ucfirst($order->appointmentBooking->status) }}</p>
                </div>
            @elseif ($order->order_type === 'wallet_topup')
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Wallet Top-up</h2>
                    <p class="text-sm text-ink-muted">₹{{ number_format($order->total_amount, 2) }} added to {{ $order->user->name }}'s wallet on successful payment.</p>
                </div>
            @endif

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold">Payment History ({{ $order->payments->count() }})</h2>
                @forelse ($order->payments as $payment)
                    <div class="flex items-center justify-between border-b border-border py-2 text-sm last:border-0">
                        <div>
                            <p class="text-sm">
                                {{ match ($payment->payment_mode) { 'cod' => 'Cash on delivery', 'pos_cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'netbanking' => 'Net banking / transfer', default => $payment->gateway ? ucfirst(str_replace('_', ' ', $payment->gateway)) : 'Payment' } }}
                                @if ($payment->gateway === 'cod' && $payment->status->value === 'pending')
                                    <span class="text-xs text-ink-muted">&middot; collect on delivery</span>
                                @endif
                            </p>
                            <p class="font-code text-xs text-ink-muted">{{ $payment->gateway_order_id ?? $payment->gateway_txn_id }}</p>
                            <p class="text-xs text-ink-muted">{{ $payment->created_at->format('d M Y, h:i A') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-code">₹{{ number_format($payment->amount, 2) }}</p>
                            <p class="text-xs
                                {{ $payment->status->value === 'success' ? 'text-success-600' : ($payment->status->value === 'failed' ? 'text-danger-600' : 'text-ink-muted') }}">
                                {{ ucfirst($payment->status->value) }}
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-ink-muted">No payment attempts recorded.</p>
                @endforelse
            </div>

            @if ($order->deliveryAssignments->isNotEmpty())
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Delivery</h2>
                    @foreach ($order->deliveryAssignments as $assignment)
                        <div class="border-b border-border py-2 text-sm last:border-0">
                            <p>{{ $assignment->deliveryAgent?->name ?? '—' }}</p>
                            <p class="text-xs text-ink-muted">{{ ucfirst(str_replace('_', ' ', $assignment->status->value)) }} &bull; Assigned {{ $assignment->assigned_at?->format('d M Y, h:i A') }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold">Customer</h2>
                @if ($order->user)
                    <p class="font-medium">{{ $order->user->name }}</p>
                    <p class="text-sm text-ink-muted">+91 {{ $order->user->mobile }}</p>
                    <a href="{{ route('admin.customers.show', $order->user) }}" class="mt-2 inline-block text-xs font-medium text-primary-500 hover:text-primary-600">View full profile →</a>
                @else
                    <p class="font-medium">{{ $order->walk_in_customer_name ?: 'Anonymous walk-in' }}</p>
                    @if ($order->walk_in_customer_phone)
                        <p class="text-sm text-ink-muted">{{ $order->walk_in_customer_phone }}</p>
                    @endif
                    <p class="mt-1 text-xs text-ink-muted">Sold at the counter without a customer account.</p>
                @endif
                @if ($order->prescription)
                    <p class="mt-3 border-t border-border pt-3 text-xs text-ink-muted">
                        From a prescription uploaded {{ $order->prescription->created_at->format('d M Y') }} &bull;
                        <a href="{{ route('admin.prescriptions.show', $order->prescription) }}" target="_blank" class="font-medium text-primary-500 hover:text-primary-600">Open file</a>
                    </p>
                @endif
                @if ($order->creator)
                    <p class="mt-3 border-t border-border pt-3 text-xs text-ink-muted">
                        {{ $order->fulfillment_type?->value === 'pos' ? 'Sold by' : 'Created by' }} <span class="font-medium text-ink">{{ $order->creator->name }}</span>
                    </p>
                @endif
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold">Franchise</h2>
                @if ($order->order_type !== 'product')
                    {{-- lab_test / appointment / wallet_topup - each has its own fulfillment entity chosen at booking time (a lab center, a hospital), not a franchise --}}
                    <p class="text-sm text-ink-muted">Not applicable for this order type.</p>
                @else
                    <div x-data="{
                        showModal: false, loading: false, items: [], changing: false,
                        selectedName: '',
                        async checkAvailability() {
                            const select = this.$refs.franchiseSelect;
                            if (! select.value) return;
                            this.selectedName = select.options[select.selectedIndex].text;
                            this.items = [];
                            this.loading = true;
                            this.showModal = true;
                            const res = await fetch('{{ route('admin.orders.availability', $order) }}?franchise_id=' + select.value);
                            const json = await res.json();
                            this.items = json.data;
                            this.loading = false;
                        }
                    }">
                        @if ($order->franchise)
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium">{{ $order->franchise->name }}</p>
                                    @if ($pincodeFranchise && (int) $pincodeFranchise->id === (int) $order->franchise_id)
                                        <span class="badge badge-lime mt-1.5">Serves pincode {{ $order->address?->pincode }}</span>
                                    @elseif ($order->address?->pincode)
                                        <span class="badge badge-sage mt-1.5">Assigned manually</span>
                                    @endif
                                </div>
                                @if ($canReassign)
                                    <button type="button" @click="changing = !changing" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700" x-text="changing ? 'Cancel' : 'Change'">Change</button>
                                @endif
                            </div>
                            @unless ($canReassign)
                                <p class="mt-2 text-xs text-ink-muted">Can't be moved now - the order is already past preparation.</p>
                            @endunless
                        @else
                            <p class="mb-1 text-sm font-medium text-warning-600">Awaiting assignment</p>
                            <p class="mb-3 text-xs text-ink-muted">
                                @if ($pincodeFranchise)
                                    <span class="font-medium text-ink">{{ $pincodeFranchise->name }}</span> serves pincode {{ $order->address?->pincode }} - preselected below.
                                @elseif ($order->address?->pincode)
                                    No franchise serves pincode {{ $order->address->pincode }} yet. Pick one manually, or add the pincode to a franchise so future orders auto-assign.
                                @else
                                    No delivery address on this order - pick a franchise manually.
                                @endif
                            </p>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('admin.orders.assign', $order) }}"
                            x-ref="assignForm"
                            class="mt-3 flex items-center gap-2"
                            @if ($order->franchise) x-show="changing" x-transition style="display: none" @endif
                        >
                            @csrf
                            <select x-ref="franchiseSelect" name="franchise_id" required class="min-w-0 flex-1 rounded-lg border border-border px-3 py-2 text-sm">
                                <option value="">Choose a franchise&hellip;</option>
                                @foreach ($franchises as $franchise)
                                    @continue((int) $franchise->id === (int) $order->franchise_id)
                                    <option value="{{ $franchise->id }}" @selected(! $order->franchise && (int) $pincodeFranchise?->id === (int) $franchise->id)>{{ $franchise->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" @click="checkAvailability()" class="rounded-lg bg-primary-500 px-3 py-2 text-sm font-medium text-white hover:bg-primary-600">{{ $order->franchise ? 'Move' : 'Assign' }}</button>
                        </form>

                        <div x-show="showModal" x-cloak style="display: none" class="fixed inset-0 z-50 flex items-center justify-center bg-forest-950/40 p-4 backdrop-blur-sm" @keydown.escape.window="showModal = false">
                            <div class="glass glass-pop w-full max-w-md rounded-2xl border p-5" @click.outside="showModal = false">
                                <h3 class="font-display font-semibold">{{ $order->franchise ? 'Move to' : 'Assign to' }} <span class="hl" x-text="selectedName"></span></h3>
                                <p class="mt-1 text-xs text-ink-muted">
                                    @if ($order->franchise)
                                        Stock reserved at {{ $order->franchise->name }} is released, then reserved at the new franchise.
                                    @endif
                                    The order can still be assigned even if some items are short - the franchise can raise a supply order for what's missing.
                                </p>

                                <div x-show="loading" class="mt-4 space-y-2">
                                    <div class="shimmer h-11 rounded-lg"></div>
                                    <div class="shimmer h-11 rounded-lg"></div>
                                </div>

                                <div x-show="!loading" class="list-rise mt-3 max-h-64 space-y-2 overflow-y-auto">
                                    <template x-for="item in items" :key="item.product_id">
                                        <div class="flex items-center justify-between rounded-lg border border-border bg-white/60 px-3 py-2 text-sm">
                                            <div>
                                                <p x-text="item.product_name"></p>
                                                <p class="text-xs text-ink-muted" x-text="'Needs ' + item.quantity_needed + ' \u00b7 ' + (item.unlimited ? 'Always in stock' : 'Has ' + item.quantity_available)"></p>
                                            </div>
                                            <span class="badge" :class="item.is_available ? 'badge-emerald' : 'badge-red'" x-text="item.is_available ? 'Available' : 'Short'"></span>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-5 flex justify-end gap-2">
                                    <button type="button" @click="showModal = false" class="rounded-lg border border-border px-3 py-2 text-sm font-medium">Cancel</button>
                                    <button type="button" @click="$refs.assignForm.submit()" class="rounded-lg bg-primary-500 px-3 py-2 text-sm font-medium text-white hover:bg-primary-600">{{ $order->franchise ? 'Confirm move' : 'Confirm assignment' }}</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            @if ($order->address)
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h2 class="mb-3 font-display font-semibold">Delivery Address</h2>
                    <p class="text-sm">{{ $order->address->label ?? 'Address' }}</p>
                    <p class="text-xs text-ink-muted">{{ $order->address->line1 }}, {{ $order->address->city }}, {{ $order->address->pincode }}</p>
                </div>
            @endif

            <div class="rounded-xl border border-border bg-canvas-raised p-5">
                <h2 class="mb-3 font-display font-semibold">Amount Breakdown</h2>
                <div class="space-y-1 text-sm">
                    <div class="flex justify-between"><span class="text-ink-muted">Subtotal</span><span>₹{{ number_format($order->subtotal_amount, 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-ink-muted">Discount</span><span>-₹{{ number_format($order->discount_amount, 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-ink-muted">Tax</span><span>₹{{ number_format($order->tax_amount, 2) }}</span></div>
                    <div class="flex justify-between"><span class="text-ink-muted">Delivery</span><span>₹{{ number_format($order->delivery_charge, 2) }}</span></div>
                    <div class="flex justify-between border-t border-border pt-1 font-semibold"><span>Total</span><span>₹{{ number_format($order->total_amount, 2) }}</span></div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
