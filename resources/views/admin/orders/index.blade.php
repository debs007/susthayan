<x-layouts.app title="Orders">
    @php
        $customerExportUrl = route('admin.orders.export', array_merge(request()->except(['page', 'po_page']), ['tab' => 'customer']));
        $franchiseExportUrl = route('admin.orders.export', array_merge(request()->except(['page', 'po_page']), ['tab' => 'franchise']));
        $posExportUrl = route('admin.orders.export', array_merge(request()->except(['page', 'po_page', 'pos_page']), ['tab' => 'pos']));
        $customerFiltered = request()->hasAny(['search', 'status', 'order_type', 'franchise_id', 'unassigned', 'from', 'to']);
        $franchiseFiltered = request()->hasAny(['po_search', 'po_status', 'po_franchise_id', 'po_from', 'po_to']);
        $posFiltered = request()->hasAny(['pos_search', 'pos_franchise_id', 'pos_customer', 'pos_payment', 'pos_rx', 'pos_from', 'pos_to']);
        $customerKeys = ['search', 'status', 'order_type', 'franchise_id', 'unassigned', 'from', 'to'];
        $franchiseKeys = ['po_search', 'po_status', 'po_franchise_id', 'po_from', 'po_to'];
        $posKeys = ['pos_search', 'pos_franchise_id', 'pos_customer', 'pos_payment', 'pos_rx', 'pos_from', 'pos_to'];
        $isSuperAdmin = auth()->user()->hasRole('Super Admin');
    @endphp

    <div x-data="{ tab: '{{ $tab }}' }">
        <x-portal.page-header
            title="All orders"
            highlight="orders"
            subtitle="Customer orders from the app, website and phone, walk-in sales at every POS counter, and the purchase orders franchises raise with suppliers."
        >
            <x-slot:actions>
                @if ($isSuperAdmin)
                    <a href="{{ route('admin.orders.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-border bg-canvas-raised px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">
                        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
                        Create order
                    </a>
                @endif
                <a
                    :href="tab === 'franchise' ? @js($franchiseExportUrl) : (tab === 'pos' ? @js($posExportUrl) : @js($customerExportUrl))"
                    href="{{ $tab === 'franchise' ? $franchiseExportUrl : ($tab === 'pos' ? $posExportUrl : $customerExportUrl) }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600"
                >
                    <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Export CSV
                </a>
            </x-slot:actions>
        </x-portal.page-header>

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600">{{ session('success') }}</div>
        @endif

        <x-portal.tabs
            class="mb-6 max-w-3xl"
            :active="$tab"
            :tabs="[
                'customer' => ['label' => 'Customer orders', 'count' => $pendingOrderCount, 'live' => true, 'countLabel' => 'confirmed, waiting to be prepared'],
                'pos' => ['label' => 'Walk-in (POS)', 'count' => $todayPosCount, 'countLabel' => 'counter sales today'],
                'franchise' => ['label' => 'Franchise orders', 'count' => $pendingPurchaseOrderCount, 'countLabel' => 'purchase orders pending approval'],
            ]"
        />

        {{-- Customer orders --}}
        <section
            x-show="tab === 'customer'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            @if ($tab !== 'customer') style="display: none" @endif
        >
            <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
                <input type="hidden" name="tab" value="customer">
                @foreach (request()->only([...$franchiseKeys, ...$posKeys]) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Order #, customer, mobile" class="w-56 rounded-lg border border-border px-3 py-2 text-sm">
                </div>
                <x-portal.date-range label="Placed between" />
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                    <select name="status" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach (\App\Enums\OrderStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ ucfirst(str_replace('_', ' ', $status->value)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Type</label>
                    <select name="order_type" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach (['product', 'lab_test', 'appointment', 'wallet_topup'] as $type)
                            <option value="{{ $type }}" @selected(request('order_type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Franchise</label>
                    <select name="franchise_id" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach ($franchises as $franchise)
                            <option value="{{ $franchise->id }}" @selected((string) request('franchise_id') === (string) $franchise->id)>{{ $franchise->name }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="mb-2 flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                    <input type="checkbox" name="unassigned" value="1" @checked(request()->boolean('unassigned'))>
                    Awaiting assignment only
                </label>
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
                @if ($customerFiltered)
                    <a href="{{ route('admin.orders.index', ['tab' => 'customer']) }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
                @endif
            </form>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between px-5 py-3.5">
                    <p class="text-sm text-ink-muted"><span class="font-display font-semibold text-ink">{{ number_format($orders->total()) }}</span> {{ Str::plural('order', $orders->total()) }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                                <th class="px-5 py-3 font-medium">Order</th>
                                <th class="px-5 py-3 font-medium">Customer</th>
                                <th class="px-5 py-3 font-medium">Franchise</th>
                                <th class="px-5 py-3 font-medium">Type</th>
                                <th class="px-5 py-3 text-right font-medium">Amount</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Placed</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($orders as $order)
                                @php $needsAssignment = ! $order->franchise && $order->order_type === 'product' && $order->status->value === 'confirmed'; @endphp
                                <tr class="{{ $needsAssignment ? 'hl-edge' : '' }}">
                                    <td class="px-5 py-3 font-code font-medium">#{{ $order->id }}</td>
                                    <td class="px-5 py-3">
                                        <p class="font-medium">{{ $order->user?->name ?? $order->walk_in_customer_name ?? 'Unknown customer' }}</p>
                                        @if ($order->user?->mobile)
                                            <p class="text-xs text-ink-muted">+91 {{ $order->user->mobile }}</p>
                                        @endif
                                        @if ($order->creator)
                                            <p class="text-[11px] text-ink-muted">Created by {{ $order->creator->name }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-ink-muted">
                                        @if ($order->franchise)
                                            {{ $order->franchise->name }}
                                        @elseif ($order->order_type === 'product')
                                            <span class="badge badge-amber">Awaiting assignment</span>
                                        @else
                                            &mdash;
                                        @endif
                                    </td>
                                    <td class="px-5 py-3"><span class="badge badge-sage">{{ str_replace('_', ' ', $order->order_type) }}</span></td>
                                    <td class="px-5 py-3 text-right font-code">₹{{ number_format($order->total_amount, 2) }}</td>
                                    <td class="px-5 py-3"><x-portal.status-badge :status="$order->status" /></td>
                                    <td class="px-5 py-3 text-xs text-ink-muted">{{ $order->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Details →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-ink-muted">No orders match these filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $orders->links() }}</div>
        </section>

        {{-- Walk-in sales (POS) at every counter --}}
        <section
            x-show="tab === 'pos'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            @if ($tab !== 'pos') style="display: none" @endif
        >
            <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
                <input type="hidden" name="tab" value="pos">
                @foreach (request()->only([...$customerKeys, ...$franchiseKeys]) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
                    <input type="text" name="pos_search" value="{{ request('pos_search') }}" placeholder="Order #, customer, mobile, staff" class="w-60 rounded-lg border border-border px-3 py-2 text-sm">
                </div>
                <x-portal.date-range prefix="pos_" label="Sold between" />
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Store</label>
                    <select name="pos_franchise_id" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All counters</option>
                        @foreach ($franchises as $franchise)
                            <option value="{{ $franchise->id }}" @selected((string) request('pos_franchise_id') === (string) $franchise->id)>{{ $franchise->name }}{{ $franchise->type === \App\Models\Franchise::TYPE_HEAD_OFFICE ? ' (head office)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Customer</label>
                    <select name="pos_customer" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        <option value="registered" @selected(request('pos_customer') === 'registered')>Registered customers</option>
                        <option value="anonymous" @selected(request('pos_customer') === 'anonymous')>Anonymous walk-ins</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Paid by</label>
                    <select name="pos_payment" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach (['pos_cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('pos_payment') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="mb-2 flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                    <input type="checkbox" name="pos_rx" value="1" @checked(request()->boolean('pos_rx'))>
                    Prescription sales only
                </label>
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
                @if ($posFiltered)
                    <a href="{{ route('admin.orders.index', ['tab' => 'pos']) }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
                @endif
            </form>

            <div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-portal.stat label="Sales" :value="number_format($posTotals->sales ?? 0)" icon="M4 7h16M4 12h16M4 17h10" hint="matching these filters" />
                <x-portal.stat label="Revenue" :value="'₹'.number_format((float) ($posTotals->revenue ?? 0), 2)" icon="M7 6h10M7 10h10M10 10c3 0 5 1.5 5 4s-2 4-5 4H8l7 4" tone="mint" />
                <x-portal.stat label="Average bill" :value="'₹'.number_format(($posTotals->sales ?? 0) > 0 ? (float) $posTotals->revenue / $posTotals->sales : 0, 2)" icon="M12 3v18M5 9h14M5 15h14" tone="lime" />
                <x-portal.stat label="Anonymous walk-ins" :value="number_format($posTotals->anonymous ?? 0)" icon="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0" tone="amber" :hint="($posTotals->stores ?? 0).' '.Str::plural('counter', $posTotals->stores ?? 0).' selling'" />
            </div>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between px-5 py-3.5">
                    <p class="text-sm text-ink-muted"><span class="font-display font-semibold text-ink">{{ number_format($posOrders->total()) }}</span> walk-in {{ Str::plural('sale', $posOrders->total()) }}</p>
                    @if ($isSuperAdmin)
                        <a href="{{ route('admin.pos.index') }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Open head office counter →</a>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                                <th class="px-5 py-3 font-medium">Sale</th>
                                <th class="px-5 py-3 font-medium">Store</th>
                                <th class="px-5 py-3 font-medium">Customer</th>
                                <th class="px-5 py-3 font-medium">Sold by</th>
                                <th class="px-5 py-3 text-right font-medium">Items</th>
                                <th class="px-5 py-3 font-medium">Paid by</th>
                                <th class="px-5 py-3 text-right font-medium">Total</th>
                                <th class="px-5 py-3 font-medium">Sold</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($posOrders as $order)
                                <tr>
                                    <td class="px-5 py-3 font-code font-medium">
                                        #{{ $order->id }}
                                        @if ($order->requires_prescription)
                                            <span class="ml-1 rounded-full bg-honey-50 px-1.5 py-0.5 text-[10px] font-medium uppercase text-honey-600">Rx</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        <p class="font-medium">{{ $order->franchise?->name ?? '—' }}</p>
                                        @if ($order->franchise?->type === \App\Models\Franchise::TYPE_HEAD_OFFICE)
                                            <p class="text-xs text-ink-muted">Head office</p>
                                        @elseif ($order->franchise?->type === \App\Models\Franchise::TYPE_SUPER)
                                            <p class="text-xs text-ink-muted">Super franchise</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        @if ($order->user)
                                            <a href="{{ route('admin.customers.show', $order->user) }}" class="font-medium hover:text-primary-600">{{ $order->user->name }}</a>
                                            <p class="text-xs text-ink-muted">+91 {{ $order->user->mobile }}</p>
                                        @else
                                            <p class="font-medium text-ink-muted">{{ $order->walk_in_customer_name ?: 'Anonymous walk-in' }}</p>
                                            @if ($order->walk_in_customer_phone)
                                                <p class="text-xs text-ink-muted">{{ $order->walk_in_customer_phone }}</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-ink-muted">{{ $order->creator?->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-right font-code text-xs">{{ $order->items_count }}</td>
                                    <td class="px-5 py-3"><span class="badge badge-sage badge-plain">{{ \App\Http\Controllers\Web\Admin\OrderController::posPaymentLabel($order->payments->first()?->payment_mode) }}</span></td>
                                    <td class="px-5 py-3 text-right font-code">₹{{ number_format($order->total_amount, 2) }}</td>
                                    <td class="px-5 py-3 text-xs text-ink-muted">{{ $order->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Details →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-12 text-center text-ink-muted">No walk-in sales match these filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $posOrders->links() }}</div>
        </section>

        {{-- Franchise orders (purchase orders to suppliers) --}}
        <section
            x-show="tab === 'franchise'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            @if ($tab !== 'franchise') style="display: none" @endif
        >
            <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
                <input type="hidden" name="tab" value="franchise">
                @foreach (request()->only([...$customerKeys, ...$posKeys]) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
                    <input type="text" name="po_search" value="{{ request('po_search') }}" placeholder="PO # or supplier" class="w-56 rounded-lg border border-border px-3 py-2 text-sm">
                </div>
                <x-portal.date-range prefix="po_" label="Raised between" />
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                    <select name="po_status" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach (\App\Enums\PurchaseOrderStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(request('po_status') === $status->value)>{{ ucfirst(str_replace('_', ' ', $status->value)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Franchise</label>
                    <select name="po_franchise_id" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach ($franchises as $franchise)
                            <option value="{{ $franchise->id }}" @selected((string) request('po_franchise_id') === (string) $franchise->id)>{{ $franchise->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
                @if ($franchiseFiltered)
                    <a href="{{ route('admin.orders.index', ['tab' => 'franchise']) }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
                @endif
            </form>

            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="flex items-center justify-between px-5 py-3.5">
                    <p class="text-sm text-ink-muted"><span class="font-display font-semibold text-ink">{{ number_format($purchaseOrders->total()) }}</span> purchase {{ Str::plural('order', $purchaseOrders->total()) }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                                <th class="px-5 py-3 font-medium">PO</th>
                                <th class="px-5 py-3 font-medium">Franchise</th>
                                <th class="px-5 py-3 font-medium">Supplier</th>
                                <th class="px-5 py-3 text-right font-medium">Items</th>
                                <th class="px-5 py-3 text-right font-medium">Amount</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Raised</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($purchaseOrders as $po)
                                <tr class="{{ $po->status->value === 'pending_approval' ? 'hl-edge' : '' }}">
                                    <td class="px-5 py-3 font-code font-medium">PO-{{ $po->id }}</td>
                                    <td class="px-5 py-3 font-medium">{{ $po->franchise?->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-ink-muted">{{ $po->supplier?->name ?? '—' }}</td>
                                    <td class="px-5 py-3 text-right font-code text-xs">{{ $po->items_count }}</td>
                                    <td class="px-5 py-3 text-right font-code">₹{{ number_format($po->total_amount, 2) }}</td>
                                    <td class="px-5 py-3"><x-portal.status-badge :status="$po->status" /></td>
                                    <td class="px-5 py-3 text-xs text-ink-muted">{{ $po->created_at->format('d M Y, h:i A') }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.purchase-orders.show', $po) }}" class="text-xs font-semibold text-primary-600 hover:text-primary-700">Details →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-ink-muted">No purchase orders match these filters.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $purchaseOrders->links() }}</div>
        </section>
    </div>
</x-layouts.app>
