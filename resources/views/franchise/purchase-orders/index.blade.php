@php
    // Shared by the franchise portal and the admin's head office pages.
    $poRoutes ??= 'franchise.purchase-orders.';
    $isHeadOffice ??= false;
@endphp
<x-layouts.app :title="$isHeadOffice ? 'Head office purchase orders' : 'Purchase Orders'">
    @if (session('success'))
        <div class="mb-6 flex items-center gap-2 rounded-lg border border-success-500/30 bg-success-50 px-4 py-2.5 text-sm text-success-600">
            <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 flex-shrink-0"><path d="m5 13 4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" class="glass flex flex-wrap items-end gap-3 rounded-xl border p-3">
            <x-portal.date-range label="Raised between" />
            <div>
                <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
                <select name="status" onchange="this.form.submit()" class="rounded-lg border border-border px-3 py-2 text-sm">
                    <option value="">All</option>
                    @foreach (\App\Enums\PurchaseOrderStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ ucfirst(str_replace('_', ' ', $status->value)) }}</option>
                    @endforeach
                </select>
            </div>
            @if (request()->hasAny(['status', 'from', 'to']))
                <a href="{{ route($poRoutes.'index') }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
            @endif
        </form>
        <a href="{{ route($poRoutes.'create') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">
            + New purchase order
        </a>
    </div>

    <div class="rounded-xl border border-border bg-canvas-raised">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                    <th class="px-5 py-3 font-medium">PO</th>
                    <th class="px-5 py-3 font-medium">Supplier</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 text-right font-medium">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($purchaseOrders as $po)
                    <tr class="cursor-pointer {{ $po->status->value === 'pending_approval' ? 'hl-edge' : '' }}" onclick="window.location='{{ route($poRoutes.'show', $po) }}'">
                        <td class="px-5 py-3 font-code text-xs font-medium">#{{ $po->id }}</td>
                        <td class="px-5 py-3">{{ $po->supplier->name }}</td>
                        <td class="px-5 py-3">
                            <x-portal.status-badge :status="$po->status" />
                        </td>
                        <td class="px-5 py-3 text-right font-code text-xs">₹{{ number_format($po->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-ink-muted">
                            No purchase orders yet. <a href="{{ route($poRoutes.'create') }}" class="font-medium text-primary-500 hover:underline">Create the first one</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($purchaseOrders->hasPages())
        <div class="mt-4">{{ $purchaseOrders->links() }}</div>
    @endif
</x-layouts.app>
