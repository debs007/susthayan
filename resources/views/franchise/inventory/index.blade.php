@php
    // Shared by the franchise portal and the admin's head office stock page.
    $stockRoute ??= 'franchise.inventory.index';
    $isHeadOffice ??= false;
    $unlimited ??= false;
@endphp
<x-layouts.app :title="$isHeadOffice ? 'Head office stock' : 'Inventory'">
    @if ($unlimited)
        <div class="glass mb-6 flex items-start gap-4 rounded-xl border p-6">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-lime-300 to-primary-500 text-white shadow-lg">
                <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5"><path d="M21 8 12 3 3 8l9 5 9-5ZM3 8v8l9 5 9-5V8m-9 5v8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <div>
                <p class="font-display text-lg font-semibold">Your shelves are <span class="hl">always full</span></p>
                <p class="mt-1 text-sm text-ink-muted">This is a super franchise: every product in the catalogue is always in stock, so there are no batches to track and no purchase orders to raise. Orders and POS sales never run short.</p>
            </div>
        </div>
    @endif

    @if ($isHeadOffice)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-ink-muted">Filled by <a href="{{ route('admin.head-office.purchase-orders.index') }}" class="font-semibold text-primary-600 hover:underline">head office purchase orders</a> to super suppliers. Head office orders are never blocked by this stock - shortages are only flagged.</p>
            <a href="{{ route('admin.head-office.purchase-orders.create') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">+ New purchase order</a>
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3" @if ($unlimited) style="display: none" @endif>
        <form method="GET" class="flex-1 max-w-sm">
            <input
                type="text" name="q" value="{{ request('q') }}"
                placeholder="Search by product name..."
                class="w-full rounded-lg border border-border px-3 py-2 text-sm focus:border-primary-500 focus:outline-none"
            >
        </form>
        <div class="flex gap-2 text-sm">
            <a href="{{ route($stockRoute) }}" class="rounded-lg px-3 py-1.5 font-medium {{ ! request('filter') ? 'bg-primary-50 text-primary-600' : 'text-ink-muted hover:bg-canvas' }}">All batches</a>
            <a href="{{ route($stockRoute, ['filter' => 'expiring']) }}" class="rounded-lg px-3 py-1.5 font-medium {{ request('filter') === 'expiring' ? 'bg-primary-50 text-primary-600' : 'text-ink-muted hover:bg-canvas' }}">Expiring soon</a>
        </div>
    </div>

    <div class="rounded-xl border border-border bg-canvas-raised" @if ($unlimited) style="display: none" @endif>
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                    <th class="px-5 py-3 font-medium">Photo</th>
                    <th class="px-5 py-3 font-medium">Product</th>
                    <th class="px-5 py-3 font-medium">Batch</th>
                    <th class="px-5 py-3 font-medium">Expiry</th>
                    <th class="px-5 py-3 text-right font-medium">In stock</th>
                    <th class="px-5 py-3 text-right font-medium">Reserved</th>
                    <th class="px-5 py-3 text-right font-medium">Available</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($batches as $batch)
                    <tr class="freshness-{{ $batch->freshness }} border-l-4">
                        <td class="px-5 py-3">
                            <a href="{{ $isHeadOffice ? route('admin.products.edit', $batch->product) : route('franchise.products.image.edit', $batch->product) }}" class="block h-10 w-10 overflow-hidden rounded-lg border border-border bg-canvas">
                                @if ($batch->product->image_url)
                                    <img src="{{ $batch->product->image_url }}" alt="" class="h-full w-full object-contain">
                                @else
                                    <span class="flex h-full w-full items-center justify-center text-[10px] text-ink-muted">Add</span>
                                @endif
                            </a>
                        </td>
                        <td class="px-5 py-3 font-medium">{{ $batch->product->name }}</td>
                        <td class="px-5 py-3 font-code text-xs text-ink-muted">{{ $batch->batch_no }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center gap-1.5 font-code text-xs">
                                <span class="freshness-dot h-1.5 w-1.5 rounded-full"></span>
                                {{ $batch->expiry_date->format('d M Y') }}
                                <span class="text-ink-muted">({{ $batch->days_to_expiry }}d)</span>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right font-code text-xs">{{ $batch->quantity }}</td>
                        <td class="px-5 py-3 text-right font-code text-xs text-ink-muted">{{ $batch->reserved_quantity }}</td>
                        <td class="px-5 py-3 text-right font-code text-xs font-semibold">{{ $batch->available_quantity }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-ink-muted">No stock on hand.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($batches->hasPages())
        <div class="mt-4">{{ $batches->links() }}</div>
    @endif
</x-layouts.app>
