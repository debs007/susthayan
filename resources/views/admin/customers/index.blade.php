<x-layouts.app title="Customers">
    @if (session('success'))
        <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600">{{ session('success') }}</div>
    @endif

    <x-portal.page-header
        title="Customers"
        highlight="Customers"
        subtitle="Everyone with a customer account - from the app, the website, a POS counter or added here. Open a row for their full profile, order history, and health data."
    >
        @if (auth()->user()->hasRole('Super Admin'))
            <x-slot:actions>
                <a href="{{ route('admin.orders.create') }}" class="inline-flex items-center gap-2 rounded-lg border border-border bg-canvas-raised px-4 py-2 text-sm font-medium text-ink hover:bg-canvas">Create order</a>
                <a href="{{ route('admin.customers.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">
                    <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/></svg>
                    Add customer
                </a>
            </x-slot:actions>
        @endif
    </x-portal.page-header>

    <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
        <div class="w-full max-w-sm">
            <label class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or mobile number" class="w-full rounded-lg border border-border px-3 py-2 text-sm">
        </div>
        <x-portal.date-range label="Joined between" />
        <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Search</button>
        @if (request()->hasAny(['search', 'from', 'to']))
            <a href="{{ route('admin.customers.index') }}" class="rounded-lg border border-border px-4 py-2 text-sm text-ink-muted">Clear</a>
        @endif
    </form>

    <div class="rounded-xl border border-border bg-canvas-raised">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                    <th class="px-5 py-3 font-medium">Customer</th>
                    <th class="px-5 py-3 font-medium">Mobile</th>
                    <th class="px-5 py-3 font-medium">Orders</th>
                    <th class="px-5 py-3 font-medium">Joined</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($customers as $customer)
                    <tr>
                        <td class="px-5 py-3 font-medium">{{ $customer->name }}</td>
                        <td class="px-5 py-3 font-code text-ink-muted">+91 {{ $customer->mobile }}</td>
                        <td class="px-5 py-3 font-code text-xs">{{ $customer->orders_count }}</td>
                        <td class="px-5 py-3 text-xs text-ink-muted">{{ $customer->created_at->format('d M Y') }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="text-xs font-medium text-primary-500 hover:text-primary-600">View Details →</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-ink-muted">No customers {{ request('search') ? 'match that search' : 'yet' }}.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $customers->links() }}</div>
</x-layouts.app>
