<div class="mx-auto max-w-4xl px-6 py-10">
    <span class="sf-eyebrow">Private to you</span>
    <h1 class="mt-1 font-display text-3xl font-medium text-forest">Health <span class="sf-gradient-text">records</span></h1>

    <div class="sf-reveal mt-8 grid grid-cols-1 gap-6 md:grid-cols-2">
        {{-- Vitals --}}
        <div class="rounded-2xl border border-line bg-surface p-5">
            <h2 class="font-display text-lg font-medium text-ink">Vitals</h2>
            <div class="mt-3 space-y-3">
                @forelse ($vitals as $vital)
                    <div class="border-b border-line pb-2 text-sm last:border-0">
                        <p class="text-xs text-ink-faint">{{ $vital->recorded_at->format('d M Y, h:i A') }}</p>
                        <p class="mt-1 text-ink-soft">
                            @if ($vital->heart_rate_bpm) HR: {{ $vital->heart_rate_bpm }} bpm &bull; @endif
                            @if ($vital->blood_pressure_label) BP: {{ $vital->blood_pressure_label }} &bull; @endif
                            @if ($vital->spo2_percentage) SpO2: {{ $vital->spo2_percentage }}% @endif
                        </p>
                    </div>
                @empty
                    <p class="text-sm text-ink-soft">No vitals logged yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Records --}}
        <div class="rounded-2xl border border-line bg-surface p-5">
            <h2 class="font-display text-lg font-medium text-ink">Lab Reports &amp; Documents</h2>
            <div class="mt-3 space-y-3">
                @forelse ($records as $record)
                    <div class="border-b border-line pb-2 text-sm last:border-0">
                        <p class="font-medium text-ink">{{ $record->title }}</p>
                        <p class="text-xs text-ink-faint">{{ ucfirst(str_replace('_', ' ', $record->type)) }} &bull; {{ $record->record_date->format('d M Y') }}</p>
                    </div>
                @empty
                    <p class="text-sm text-ink-soft">No records uploaded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Prescriptions --}}
    <div class="mt-6 rounded-2xl border border-line bg-surface p-5">
        <h2 class="font-display text-lg font-medium text-ink">Prescriptions</h2>

        <form wire:submit="uploadPrescription" class="mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-dashed border-leaf-300 bg-white/40 p-3">
            <input type="file" wire:model="prescriptionFile" accept=".jpg,.jpeg,.png,.pdf" class="text-sm">
            <button type="submit" wire:loading.attr="disabled" wire:target="prescriptionFile,uploadPrescription" class="rounded-full bg-brand px-5 py-2 text-sm font-medium text-white hover:bg-brand-hover">
                <span wire:loading.remove wire:target="uploadPrescription">Upload</span>
                <span wire:loading wire:target="uploadPrescription">Uploading&hellip;</span>
            </button>
        </form>
        @error('prescriptionFile') <p class="mt-2 text-sm text-danger">{{ $message }}</p> @enderror
        @if ($uploadMessage)
            <p class="sf-pop-in sf-chip sf-chip-green mt-3" wire:key="upload-msg-{{ md5($uploadMessage) }}">{{ $uploadMessage }}</p>
        @endif

        @if ($requestMessage)
            <p class="sf-pop-in sf-chip sf-chip-green mt-3" wire:key="request-msg-{{ md5($requestMessage) }}">{{ $requestMessage }}</p>
        @endif

        {{-- Tap "Request order" on any prescription (even before it's
             approved), pick where to deliver, and the pharmacy serving
             that pincode prepares the order. The same prescription can be
             ordered from again, any number of times. --}}
        <div class="sf-reveal mt-5 space-y-3">
            @forelse ($prescriptions as $prescription)
                <div class="rounded-xl border border-line bg-white/50 p-3 text-sm" wire:key="rx-{{ $prescription->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-leaf-100 to-mint/60 text-leaf-700">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5M9 13h6m-6 4h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </span>
                            <div>
                                <p class="text-xs text-ink-faint">{{ $prescription->created_at->format('d M Y, h:i A') }}</p>
                                @if ($prescription->order_request_pending)
                                    <p class="text-xs font-medium text-leaf-700">{{ $prescription->orders->isEmpty() ? 'Order requested' : 'New order requested' }}{{ $prescription->address ? ' · deliver to '.$prescription->address->city.' '.$prescription->address->pincode : '' }}</p>
                                @endif
                                @if ($prescription->orders->isNotEmpty())
                                    <a href="{{ route('storefront.orders') }}" wire:navigate class="text-xs font-semibold text-brand hover:underline">
                                        {{ $prescription->orders->count() === 1 ? 'Order' : 'Orders' }} {{ $prescription->orders->take(3)->map(fn ($o) => '#'.$o->id)->join(', ') }}{{ $prescription->orders->count() > 3 ? ' and '.($prescription->orders->count() - 3).' more' : '' }} &rarr;
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="sf-chip sf-dot {{ $prescription->verification_status === 'approved' ? 'sf-chip-green' : ($prescription->verification_status === 'rejected' ? 'sf-chip-red' : 'sf-chip-amber') }}">
                                {{ ucfirst($prescription->verification_status) }}
                            </span>
                            @if ($prescription->canRequestOrder() && $requestingId !== $prescription->id)
                                <button type="button" wire:click="startRequest({{ $prescription->id }})" class="rounded-full {{ $prescription->order_request_pending ? 'border border-line px-3.5 py-1.5 text-xs font-semibold text-ink-soft hover:border-brand hover:text-brand' : 'bg-brand px-4 py-1.5 text-xs font-semibold text-white' }}">
                                    {{ $prescription->order_request_pending ? 'Change address' : ($prescription->orders->isEmpty() ? 'Request order' : 'Order again') }}
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($requestingId === $prescription->id)
                        <div class="sf-pop-in mt-3 rounded-xl border border-leaf-200 bg-white/80 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-leaf-700">Deliver to</p>
                            @if ($addresses->isEmpty())
                                <p class="mt-2 text-sm text-ink-soft">You don't have a saved address yet. <a href="{{ route('storefront.account') }}" wire:navigate class="font-semibold text-brand hover:underline">Add one in your account</a>, then come back.</p>
                            @else
                                <div class="mt-2 space-y-1">
                                    @foreach ($addresses as $address)
                                        <label class="sf-option text-sm text-ink">
                                            <input type="radio" wire:model="requestAddressId" value="{{ $address->id }}">
                                            <span>
                                                {{ $address->label ? $address->label.' - ' : '' }}{{ $address->line1 }}, {{ $address->city }} <span class="font-semibold">{{ $address->pincode }}</span>
                                                @if ($address->is_default)
                                                    <span class="sf-chip sf-chip-green ml-1 !py-0 !text-[10px]">Default</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                            @if ($requestError)
                                <p class="mt-2 text-xs text-danger">{{ $requestError }}</p>
                            @endif
                            <div class="mt-3 flex items-center gap-2">
                                @if ($addresses->isNotEmpty())
                                    <button type="button" wire:click="confirmRequest" wire:loading.attr="disabled" wire:target="confirmRequest" class="rounded-full bg-brand px-5 py-2 text-xs font-semibold text-white">Confirm request</button>
                                @endif
                                <button type="button" wire:click="cancelRequest" class="rounded-full border border-line px-4 py-2 text-xs font-semibold text-ink-soft hover:border-brand">Cancel</button>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-ink-soft">No prescriptions uploaded yet.</p>
            @endforelse
        </div>
    </div>
</div>
