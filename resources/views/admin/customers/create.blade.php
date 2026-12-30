<x-layouts.app title="Add customer">
    <a href="{{ route('admin.customers.index') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm text-ink-muted hover:text-ink">
        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Back to customers
    </a>

    <x-portal.page-header
        title="Add a customer"
        highlight="customer"
        subtitle="For someone who called, messaged or walked in. When they log in to the app or website with this mobile number, they'll land in this account with their orders already there."
    />

    <x-form.errors />

    <form
        method="POST" action="{{ route('admin.customers.store') }}"
        x-data="customerForm(@js(old('mobile', $mobile)), {{ old('add_address') ? 'true' : 'false' }})"
        class="max-w-2xl space-y-6 rounded-xl border border-border bg-canvas-raised p-8"
    >
        @csrf
        @if ($next)
            <input type="hidden" name="next" value="{{ $next }}">
        @endif

        <div>
            <label for="mobile" class="mb-2 block text-sm font-medium">Mobile number *</label>
            <input
                type="tel" name="mobile" id="mobile" x-model="mobile" @input.debounce.400ms="check()" required autofocus
                inputmode="numeric" placeholder="10-digit mobile"
                class="w-full rounded-lg border px-3.5 py-2.5 text-sm focus:border-primary-500 focus:outline-none {{ $errors->has('mobile') ? 'border-danger-500' : 'border-border' }}"
            >
            @error('mobile')
                <p class="mt-1.5 text-xs text-danger-500">{{ $message }}</p>
            @enderror
            <template x-if="existing">
                <div class="mt-2 rounded-lg border border-honey-500/30 bg-honey-50 px-3 py-2 text-xs text-honey-700">
                    This number already belongs to <strong x-text="existing.name"></strong>
                    (<span x-text="existing.orders_count"></span> orders, joined <span x-text="existing.joined"></span>).
                    <a :href="existing.url" class="font-semibold underline">Open their profile</a>
                    @if ($next === 'order')
                        or <a :href="'{{ route('admin.orders.create') }}?customer=' + existing.id" class="font-semibold underline">create their order</a>
                    @endif
                    instead.
                </div>
            </template>
            <p x-show="!existing && mobile.length > 0 && valid === false" x-cloak class="mt-1.5 text-xs text-ink-muted">Enter a 10-digit Indian mobile number (starting 6-9).</p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <x-form.field name="name" label="Full name" required />
            <x-form.field name="email" label="Email (optional)" type="email" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="gender" class="mb-2 block text-sm font-medium">Gender (optional)</label>
                <select name="gender" id="gender" class="w-full rounded-lg border border-border bg-canvas-raised px-3.5 py-2.5 text-sm focus:border-primary-500 focus:outline-none">
                    <option value="">Not given</option>
                    @foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('gender') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-form.field name="dob" label="Date of birth (optional)" type="date" />
        </div>

        <div class="rounded-xl border border-border p-5">
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="add_address" value="1" x-model="addAddress">
                Add a delivery address
            </label>

            <div x-show="addAddress" x-cloak class="mt-5 space-y-5">
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form.field name="address[label]" label="Label" value="Home" />
                    <div class="sm:col-span-2">
                        <x-form.field name="address[line1]" label="House / street" required />
                    </div>
                </div>
                <x-form.field name="address[line2]" label="Area / landmark" />
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form.field name="address[city]" label="City" required />
                    <x-form.field name="address[state]" label="State" value="West Bengal" required />
                    <x-form.field name="address[pincode]" label="Pincode" required inputmode="numeric" maxlength="6" />
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 border-t border-border pt-6">
            <button type="submit" :disabled="!!existing" :class="{ 'opacity-40 cursor-not-allowed': !!existing }" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-medium text-white hover:bg-primary-600">
                {{ $next === 'order' ? 'Add customer & create order' : 'Add customer' }}
            </button>
            <a href="{{ route('admin.customers.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-ink-muted hover:bg-canvas">Cancel</a>
        </div>
    </form>

    <script>
        function customerForm(mobile, addAddress) {
            return {
                mobile: mobile || '',
                addAddress,
                existing: null,
                valid: null,
                init() { if (this.mobile) this.check(); },
                async check() {
                    this.existing = null;
                    const digits = this.mobile.replace(/\D/g, '');
                    if (digits.length < 10) { this.valid = null; return; }
                    try {
                        const res = await fetch(@js(route('admin.customers.lookup')) + '?mobile=' + encodeURIComponent(this.mobile), { headers: { Accept: 'application/json' } });
                        const data = await res.json();
                        this.valid = data.valid;
                        this.existing = data.customer;
                    } catch (e) { /* lookup is only a convenience - the server checks again */ }
                },
            };
        }
    </script>
</x-layouts.app>
