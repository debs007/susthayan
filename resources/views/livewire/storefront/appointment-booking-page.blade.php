<div class="mx-auto max-w-3xl px-6 py-10" x-data
     x-on:payment-ready.window="
        var rzp = new Razorpay({
            key: $wire.razorpayKey,
            amount: $wire.amountInPaise,
            currency: 'INR',
            order_id: $wire.razorpayOrderId,
            name: 'Susthayan',
            description: 'Appointment Booking #' + $wire.orderId,
            handler: function (response) {
                $wire.verifyPayment(response.razorpay_order_id, response.razorpay_payment_id, response.razorpay_signature);
            },
            theme: { color: '#208060' },
        });
        rzp.open();
     ">
    <span class="sf-eyebrow">Verified doctors</span>
    <h1 class="mt-1 font-display text-3xl font-medium text-forest">Book a <span class="sf-gradient-text">doctor</span></h1>

    {{-- Step progress: the bar fills as each step is completed --}}
    @php $flow = ['department' => 'Specialty', 'doctor' => 'Doctor', 'hospital' => 'Hospital', 'date' => 'Date & pay']; $at = (int) array_search($step, array_keys($flow), true); @endphp
    <div class="sf-glass mt-5 rounded-2xl border p-3">
        <div class="flex items-center gap-2">
            @foreach ($flow as $key => $label)
                <div class="flex flex-1 items-center gap-2">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-all duration-500 {{ $loop->index < $at ? 'bg-gradient-to-br from-leaf-400 to-brand text-white' : ($loop->index === $at ? 'bg-gradient-to-br from-lime to-leaf-500 text-forest ring-4 ring-lime/40' : 'bg-white/80 text-ink-faint ring-1 ring-line') }}">
                        @if ($loop->index < $at)
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </span>
                    <span class="hidden text-xs font-semibold sm:inline {{ $loop->index <= $at ? 'text-forest' : 'text-ink-faint' }}">{{ $label }}</span>
                    @unless ($loop->last)
                        <span class="h-0.5 flex-1 overflow-hidden rounded-full bg-line"><span class="block h-full rounded-full bg-gradient-to-r from-lime via-leaf-400 to-brand transition-all duration-700" style="width: {{ $loop->index < $at ? '100%' : '0%' }}"></span></span>
                    @endunless
                </div>
            @endforeach
        </div>
    </div>

    @if ($errorMessage)
        <p class="sf-pop-in mt-4 rounded-xl border border-danger/20 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $errorMessage }}</p>
    @endif

    {{-- Step: department --}}
    @if ($step === 'department')
        <div class="sf-reveal mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3" wire:key="appt-step-department" wire:transition>
            @forelse ($departments as $department)
                <button wire:click="selectDepartment({{ $department->id }})" class="rounded-xl border border-line bg-surface p-4 text-center hover:border-brand">
                    <span class="block text-sm font-medium text-ink">{{ $department->name }}</span>
                    <span class="sf-chip sf-chip-green mt-2 !py-0.5 !text-[11px]">{{ $department->doctors_count }} doctors</span>
                </button>
            @empty
                <p class="col-span-full text-sm text-ink-soft">No departments are available right now.</p>
            @endforelse
        </div>
    @endif

    {{-- Step: doctor --}}
    @if ($step === 'doctor')
        <div class="mt-6" wire:key="appt-step-doctor" wire:transition>
            <button wire:click="backTo('department')" class="sf-press mb-4 rounded-full border border-line px-4 py-1.5 text-sm font-semibold text-ink-soft hover:border-brand hover:text-brand">&larr; Change department</button>
            <div class="sf-reveal grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @forelse ($doctors as $doctor)
                    <button wire:click="selectDoctor({{ $doctor->id }})" class="flex flex-col items-center gap-2 rounded-xl border border-line bg-surface p-4 text-center hover:border-brand">
                        {{-- Gradient ring around the photo --}}
                        <div class="rounded-full bg-gradient-to-br from-lime via-leaf-400 to-forest p-[3px] shadow-lg shadow-forest/20">
                            <div class="sf-well flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white">
                                @if ($doctor->photo_url)
                                    <img src="{{ $doctor->photo_url }}" alt="" class="sf-fade h-full w-full object-cover" loading="lazy">
                                @else
                                    <span class="font-display text-xl text-leaf-700">{{ substr($doctor->name, 0, 1) }}</span>
                                @endif
                            </div>
                        </div>
                        <span class="line-clamp-2 text-sm font-medium leading-snug text-ink">{{ $doctor->name }}</span>
                        <span class="text-xs text-ink-faint">{{ $doctor->degree }}</span>
                        <span class="text-xs text-ink-faint">{{ $doctor->years_of_experience }} yrs experience</span>
                    </button>
                @empty
                    <p class="col-span-full text-sm text-ink-soft">No doctors in this department right now.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Step: hospital / affiliation --}}
    @if ($step === 'hospital' && $selectedDoctor)
        <div class="mt-6" wire:key="appt-step-hospital" wire:transition>
            <button wire:click="backTo('doctor')" class="sf-press mb-4 rounded-full border border-line px-4 py-1.5 text-sm font-semibold text-ink-soft hover:border-brand hover:text-brand">&larr; Change doctor</button>
            <p class="text-sm text-ink-soft">{{ $selectedDoctor->name }} &bull; {{ $selectedDoctor->degree }}</p>
            <h2 class="mt-1 font-display text-lg font-medium text-ink">Choose a hospital</h2>

            <div class="sf-reveal mt-4 space-y-3">
                @forelse ($affiliations as $affiliation)
                    @php
                        $availableDays = $affiliation->visitDays->pluck('day_of_week')->all();
                        $weekDays = ['monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed', 'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun'];
                    @endphp
                    <button wire:click="selectAffiliation({{ $affiliation->id }})" class="block w-full rounded-xl border border-line bg-surface p-4 text-left hover:border-brand">
                        <div class="flex items-center justify-between">
                            <span>
                                <span class="block text-sm font-medium text-ink">{{ $affiliation->hospital->name }}</span>
                                <span class="block text-xs text-ink-faint">{{ $affiliation->hospital->fullAddress() }}</span>
                            </span>
                            <span class="sf-chip sf-chip-green !text-sm">₹{{ $affiliation->consultation_charge }}</span>
                        </div>
                        {{-- At-a-glance weekly pattern - which days this doctor actually visits this hospital --}}
                        <div class="mt-3 flex gap-1">
                            @foreach ($weekDays as $key => $label)
                                <span class="flex h-6 flex-1 items-center justify-center rounded-md text-[10px] font-semibold {{ in_array($key, $availableDays) ? 'bg-gradient-to-br from-leaf-400 to-brand text-white shadow-sm' : 'bg-white/60 text-ink-faint' }}">
                                    {{ $label }}
                                </span>
                            @endforeach
                        </div>
                    </button>
                @empty
                    <p class="text-sm text-ink-soft">This doctor isn't affiliated with any hospital right now.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Step: date + confirm --}}
    @if ($step === 'date')
        <div class="sf-glass mt-6 rounded-2xl border p-6" wire:key="appt-step-date" wire:transition>
            <button wire:click="backTo('hospital')" class="sf-press mb-4 rounded-full border border-line px-4 py-1.5 text-sm font-semibold text-ink-soft hover:border-brand hover:text-brand">&larr; Change hospital</button>
            <h2 class="font-display text-lg font-medium text-ink">Choose a date</h2>
            <p class="mt-1 text-xs text-ink-faint">Only days this doctor visits the hospital will be accepted.</p>

            <input wire:model="scheduledDate" type="date" min="{{ now()->toDateString() }}" class="mt-3 rounded-xl border border-line px-4 py-2.5 text-sm outline-none focus:border-leaf-300">

            <button
                wire:click="confirmBooking"
                wire:loading.attr="disabled"
                wire:target="confirmBooking"
                class="mt-6 block w-full rounded-full bg-brand px-7 py-3.5 text-base font-semibold text-white disabled:bg-ink-faint"
            >
                <span wire:loading.remove wire:target="confirmBooking">Book &amp; Pay</span>
                <span wire:loading wire:target="confirmBooking">Booking&hellip;</span>
            </button>
        </div>
    @endif
</div>
