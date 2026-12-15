<x-layouts.app title="Settlements">
    <form method="GET" class="glass mb-6 flex flex-wrap items-end gap-3 rounded-xl border p-4">
        <x-portal.date-range label="Settlement period" />
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
            <select name="status" class="rounded-lg border border-border px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach (['generated', 'paid'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
        @if (request()->hasAny(['status', 'from', 'to']))
            <a href="{{ route('franchise.settlements.index') }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
        @endif
    </form>

    <div class="rounded-xl border border-border bg-canvas-raised">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-ink-muted">
                    <th class="px-5 py-3 font-medium">Period</th>
                    <th class="px-5 py-3 text-right font-medium">Gross sales</th>
                    <th class="px-5 py-3 text-right font-medium">Commission</th>
                    <th class="px-5 py-3 text-right font-medium">Net payable</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($settlements as $settlement)
                    <tr>
                        <td class="px-5 py-3 font-code text-xs">{{ $settlement->period_start->format('d M') }} - {{ $settlement->period_end->format('d M Y') }}</td>
                        <td class="px-5 py-3 text-right font-code text-xs">₹{{ number_format($settlement->gross_sales, 2) }}</td>
                        <td class="px-5 py-3 text-right font-code text-xs text-ink-muted">₹{{ number_format($settlement->commission_amount, 2) }}</td>
                        <td class="px-5 py-3 text-right font-code text-xs font-semibold">₹{{ number_format($settlement->net_payable, 2) }}</td>
                        <td class="px-5 py-3">
                            <x-portal.status-badge :status="$settlement->status" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-12 text-center text-ink-muted">No settlements generated for your store yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($settlements->hasPages())
        <div class="mt-4">{{ $settlements->links() }}</div>
    @endif
</x-layouts.app>
