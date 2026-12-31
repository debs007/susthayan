<x-layouts.app title="Prescriptions">
    @php $isSuperAdmin = auth('web')->user()->hasRole('Super Admin'); @endphp

    <div x-data="{ tab: '{{ $tab }}' }">
        <x-portal.page-header
            title="Prescriptions"
            highlight="Prescriptions"
            subtitle="When a customer requests an order from a prescription, it goes to the franchise serving their delivery pincode - or to you when no franchise does. You can create an order from any approved prescription, as many times as you need."
        />

        @if (session('success'))
            <div class="mb-5 rounded-lg border border-success-200 bg-success-50 px-4 py-3 text-sm text-success-600">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-5 rounded-lg border border-danger-500/30 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ session('error') }}</div>
        @endif

        {{-- Each tab is its own page of results (filters differ), so the
             tabs navigate rather than switching in place. --}}
        <div class="tabbar mb-6 max-w-xl" role="tablist">
            <span class="tabbar-indicator" style="width: calc((100% - 0.6rem) / 2); transform: translateX({{ $tab === 'franchise' ? 100 : 0 }}%);" aria-hidden="true"></span>
            <a href="{{ route('admin.prescriptions.index', ['tab' => 'admin']) }}" class="tabbar-tab" role="tab" aria-selected="{{ $tab === 'admin' ? 'true' : 'false' }}">
                Admin prescriptions
                @if ($adminActionCount > 0)
                    <span class="count-badge {{ $tab === 'admin' ? 'count-badge-muted' : 'count-badge-live' }}" title="Need review or an order">{{ $adminActionCount }}</span>
                @endif
            </a>
            <a href="{{ route('admin.prescriptions.index', ['tab' => 'franchise']) }}" class="tabbar-tab" role="tab" aria-selected="{{ $tab === 'franchise' ? 'true' : 'false' }}">
                Franchise prescriptions
                @if ($franchiseActionCount > 0)
                    <span class="count-badge count-badge-muted" title="Waiting on a franchise">{{ $franchiseActionCount }}</span>
                @endif
            </a>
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
            <div>
                <label class="mb-1 block text-xs font-medium text-ink-muted">Show</label>
                <select name="show" class="rounded-lg border border-border px-3 py-2 text-sm">
                    <option value="">Everything</option>
                    <option value="action" @selected(request('show') === 'action')>Needs action</option>
                    <option value="requested" @selected(request('show') === 'requested')>Order requested</option>
                </select>
            </div>
            @if ($tab === 'franchise')
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Franchise</label>
                    <select name="franchise_id" class="rounded-lg border border-border px-3 py-2 text-sm">
                        <option value="">All</option>
                        @foreach ($franchises as $franchise)
                            <option value="{{ $franchise->id }}" @selected((string) request('franchise_id') === (string) $franchise->id)>{{ $franchise->name }}{{ $franchise->isSuper() ? ' (super)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">Filter</button>
            @if (request()->hasAny(['status', 'from', 'to', 'show', 'search', 'franchise_id']))
                <a href="{{ route('admin.prescriptions.index', ['tab' => $tab]) }}" class="mb-2 text-sm text-ink-muted hover:text-ink">Clear</a>
            @endif
        </form>

        @if ($tab === 'admin')
            <p class="mb-3 text-xs text-ink-muted">Yours to review and fulfil from head office stock: no franchise serves the customer's pincode, the customer hasn't asked for an order yet, or you moved it here. New requests are on top.</p>
        @else
            <p class="mb-3 text-xs text-ink-muted">Being handled by franchises. Any still waiting for an order can be moved to admin - or create the order yourself, fulfilled from head office.</p>
        @endif

        <x-portal.prescription-list
            :prescriptions="$prescriptions"
            portal="admin"
            :can-verify="$isSuperAdmin && $tab === 'admin'"
            :can-create-order="$isSuperAdmin"
            :can-move-to-admin="$isSuperAdmin && $tab === 'franchise'"
            :show-franchise="$tab === 'franchise'"
        >
            {{ request()->hasAny(['status', 'from', 'to', 'show', 'search', 'franchise_id']) ? 'No prescriptions match these filters.' : ($tab === 'admin' ? 'Nothing in the admin queue.' : 'No prescriptions with franchises.') }}
        </x-portal.prescription-list>

        <div class="mt-4">{{ $prescriptions->links() }}</div>
    </div>
</x-layouts.app>
