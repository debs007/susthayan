{{--
    The prescription list both portals share. $portal picks the route
    names ('admin' or 'franchise'); the flags decide which actions show.
--}}
@props([
    'prescriptions',
    'portal' => 'admin',
    'canVerify' => false,
    'canCreateOrder' => false,
    'canMoveToAdmin' => false,
    'showFranchise' => false,
])

@php
    $fileRoute = $portal === 'admin' ? 'admin.prescriptions.show' : 'franchise.prescriptions.file';
    $userFranchiseId = (int) auth('web')->user()->franchise_id;
@endphp

<div class="list-rise space-y-3">
    @forelse ($prescriptions as $prescription)
        @php
            $isPdf = str_ends_with(strtolower($prescription->file_path), '.pdf');
            $fileUrl = route($fileRoute, $prescription);
            // The admin can order from any approved prescription, any number of
            // times. A franchise makes one order per customer request to it.
            $routedHere = $portal === 'admin' || (int) $prescription->franchise_id === $userFranchiseId;
            $orderReady = $canCreateOrder && ($portal === 'admin'
                ? $prescription->isReadyForAdminOrder()
                : $prescription->isReadyForFranchiseOrder($userFranchiseId));
            $needsReview = $prescription->verification_status === 'pending';
            $isRequested = $prescription->order_request_pending && $routedHere;
            $awaitingOrder = $prescription->verification_status === 'approved' && $isRequested;
            $isRepeat = $prescription->order_request_count > 1 || $prescription->orders->isNotEmpty();
        @endphp
        <div
            x-data="{ mode: null }"
            class="rounded-xl border border-border bg-canvas-raised p-4 {{ $needsReview || $awaitingOrder ? 'hl-edge' : '' }}"
            wire:key="prescription-{{ $prescription->id }}"
        >
            <div class="flex flex-wrap items-start gap-4">
                {{-- File preview --}}
                <a href="{{ $fileUrl }}" target="_blank" class="block h-20 w-20 shrink-0 overflow-hidden rounded-lg border border-border bg-white">
                    @if ($isPdf)
                        <span class="flex h-full w-full flex-col items-center justify-center gap-1 text-primary-600">
                            <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8l-5-5Zm0 0v5h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span class="text-[10px] font-semibold">PDF</span>
                        </span>
                    @else
                        <img src="{{ $fileUrl }}" alt="Prescription" class="h-full w-full object-cover" loading="lazy">
                    @endif
                </a>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-medium">{{ $prescription->user->name }}</p>
                        <span class="font-code text-xs text-ink-muted">+91 {{ $prescription->user->mobile }}</span>
                        <x-portal.status-badge :status="$prescription->verification_status" />
                        @if ($showFranchise)
                            @if ($prescription->franchise)
                                <span class="badge badge-sage">{{ $prescription->franchise->name }}</span>
                                @if ($prescription->franchise->isSuper())
                                    <span class="badge badge-lime">Super</span>
                                @endif
                            @elseif ($prescription->order_id)
                                <span class="badge badge-sage">Via order #{{ $prescription->order_id }}</span>
                            @endif
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-ink-muted">Uploaded {{ $prescription->created_at->format('d M Y, h:i A') }}</p>

                    @if ($isRequested)
                        <p class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                            <span class="badge {{ $isRepeat ? 'badge-lime' : 'badge-emerald' }} badge-dot">{{ $isRepeat ? 'Order requested again' : 'Order requested' }} {{ $prescription->order_requested_at?->diffForHumans() }}</span>
                            @if ($prescription->address)
                                <span class="text-ink-muted">Deliver to {{ $prescription->address->line1 }}, {{ $prescription->address->city }} <span class="font-semibold text-ink">{{ $prescription->address->pincode }}</span></span>
                            @endif
                        </p>
                    @elseif (! $prescription->order_requested_at && $prescription->orders->isEmpty())
                        <p class="mt-1.5 text-xs text-ink-muted">The customer hasn't asked for an order from it yet.</p>
                    @endif

                    @if ($prescription->orders->isNotEmpty())
                        <p class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                            {{ $prescription->orders->count() }} {{ Str::plural('order', $prescription->orders->count()) }} from it:
                            @foreach ($prescription->orders->take(5) as $made)
                                <a href="{{ route($portal === 'admin' ? 'admin.orders.show' : 'franchise.orders.show', $made->id) }}" class="font-semibold text-primary-700 hover:underline" title="{{ $made->created_at?->format('d M Y') }} - {{ str_replace('_', ' ', $made->status->value) }}">#{{ $made->id }}</a>
                            @endforeach
                            @if ($prescription->orders->count() > 5)
                                <span>and {{ $prescription->orders->count() - 5 }} earlier</span>
                            @endif
                        </p>
                    @endif

                    @if ($prescription->verification_status === 'rejected' && $prescription->rejection_reason)
                        <p class="mt-1.5 text-xs text-danger-600">Rejected: {{ $prescription->rejection_reason }}</p>
                    @endif
                    @if ($prescription->verification_status === 'approved' && $prescription->medicines->isNotEmpty())
                        <p class="mt-1.5 text-xs text-ink-muted"><span class="font-medium text-ink">Medicines:</span> {{ $prescription->medicines->pluck('medicine_name')->join(', ') }}</p>
                    @endif
                    @if ($prescription->verifiedBy)
                        <p class="mt-0.5 text-[11px] text-ink-muted">Reviewed by {{ $prescription->verifiedBy->name }} {{ $prescription->verified_at?->diffForHumans() }}</p>
                    @endif
                </div>

                {{-- Actions --}}
                <div class="flex flex-wrap items-center justify-end gap-2">
                    @if ($canVerify && $needsReview)
                        <button type="button" @click="mode = mode === 'approve' ? null : 'approve'" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-medium text-white">Approve</button>
                        <button type="button" @click="mode = mode === 'reject' ? null : 'reject'" class="rounded-lg border border-danger-500/30 px-3 py-1.5 text-xs font-medium text-danger-600 hover:bg-danger-50">Reject</button>
                    @endif
                    @if ($orderReady)
                        <a href="{{ route($portal.'.prescriptions.create-order', $prescription) }}" class="rounded-lg {{ $awaitingOrder || $prescription->orders->isEmpty() ? 'bg-primary-500 text-white' : 'border border-primary-500 text-primary-700' }} px-3 py-1.5 text-xs font-medium">{{ $prescription->orders->isEmpty() ? 'Create order' : 'Create another order' }} &rarr;</a>
                    @elseif ($canCreateOrder && $needsReview && $isRequested && ($canVerify || $portal === 'franchise'))
                        <span class="text-[11px] text-ink-muted">Approve it to create the order</span>
                    @endif
                    @if ($canMoveToAdmin && $prescription->franchise_id !== null && ($prescription->order_request_pending || ! $prescription->order_id))
                        <form method="POST" action="{{ route('admin.prescriptions.move-to-admin', $prescription) }}" onsubmit="return confirm('Move this prescription from {{ addslashes($prescription->franchise?->name ?? 'the franchise') }} to admin?')">
                            @csrf
                            <button type="submit" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-ink">Move to admin</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($canVerify && $needsReview)
                <form x-show="mode === 'approve'" x-cloak x-transition method="POST" action="{{ route($portal.'.prescriptions.verify', $prescription) }}" class="mt-3 space-y-2 rounded-lg border border-primary-200 bg-primary-50/50 p-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="approved">
                    <label class="block text-xs font-medium text-ink-muted">Medicines on the prescription <span class="font-normal">(optional, one per line - used as the starting lines when creating the order)</span></label>
                    <textarea name="medicines_text" rows="3" placeholder="Paracetamol 650&#10;Azithromycin 500" class="w-full rounded-lg border border-border px-3 py-2 text-sm"></textarea>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-medium text-white">Confirm approval</button>
                        <button type="button" @click="mode = null" class="rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-ink-muted">Cancel</button>
                    </div>
                </form>
                <form x-show="mode === 'reject'" x-cloak x-transition method="POST" action="{{ route($portal.'.prescriptions.verify', $prescription) }}" class="mt-3 space-y-2 rounded-lg border border-danger-500/30 bg-danger-50/50 p-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="rejected">
                    <textarea name="rejection_reason" rows="2" placeholder="Reason for rejection (the customer sees this)..." required class="w-full rounded-lg border border-border px-3 py-2 text-sm"></textarea>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-lg bg-danger-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-danger-600">Confirm reject</button>
                        <button type="button" @click="mode = null" class="rounded-lg border border-border px-3 py-1.5 text-xs font-medium text-ink-muted">Cancel</button>
                    </div>
                </form>
            @endif
        </div>
    @empty
        <div class="rounded-xl border border-border bg-canvas-raised px-5 py-14 text-center text-ink-muted">
            {{ $slot->isNotEmpty() ? $slot : 'No prescriptions here.' }}
        </div>
    @endforelse
</div>
