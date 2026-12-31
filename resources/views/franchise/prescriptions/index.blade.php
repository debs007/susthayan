<x-layouts.app title="Prescriptions">
    <x-portal.page-header
        title="Prescriptions"
        highlight="Prescriptions"
        subtitle="Sent here because the customer's delivery pincode is one your store serves. Review them, then create the order from what you have in stock. When a customer asks again for the same prescription, it comes back here."
    />

    @if (session('success'))
        <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600">{{ session('success') }}</div>
    @endif

    <div class="tabbar mb-6 max-w-md" role="tablist">
        <span class="tabbar-indicator" style="width: calc((100% - 0.6rem) / 2); transform: translateX({{ $tab === 'all' ? 100 : 0 }}%);" aria-hidden="true"></span>
        <a href="{{ route('franchise.prescriptions.index') }}" class="tabbar-tab" role="tab" aria-selected="{{ $tab === 'action' ? 'true' : 'false' }}">
            Needs action
            @if ($actionCount > 0)
                <span class="count-badge {{ $tab === 'action' ? 'count-badge-muted' : 'count-badge-live' }}">{{ $actionCount }}</span>
            @endif
        </a>
        <a href="{{ route('franchise.prescriptions.index', ['tab' => 'all']) }}" class="tabbar-tab" role="tab" aria-selected="{{ $tab === 'all' ? 'true' : 'false' }}">All prescriptions</a>
    </div>

    <form method="GET" class="glass mb-5 flex flex-wrap items-end gap-3 rounded-xl border p-4">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Customer</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or mobile" class="w-48 rounded-lg border border-border px-3 py-2 text-sm">
        </div>
        <x-portal.date-range label="Uploaded between" />
        <div>
            <label class="mb-1 block text-xs font-medium text-ink-muted">Status</label>
            <select name="status" class="rounded-lg border border-border px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach (['pending', 'approved', 'rejected'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
        @if (request()->hasAny(['status', 'from', 'to', 'search']))
            <a href="{{ route('franchise.prescriptions.index', ['tab' => $tab]) }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
        @endif
    </form>

    @unless ($canVerify)
        <p class="mb-3 text-xs text-ink-muted">Only a pharmacist can approve or reject a prescription - you can create the order once it's approved.</p>
    @endunless

    <x-portal.prescription-list
        :prescriptions="$prescriptions"
        portal="franchise"
        :can-verify="$canVerify"
        :can-create-order="true"
    >
        {{ $tab === 'action' ? 'Nothing waiting on your store right now.' : 'No prescriptions have been sent to your store yet.' }}
    </x-portal.prescription-list>

    <div class="mt-4">{{ $prescriptions->links() }}</div>
</x-layouts.app>
