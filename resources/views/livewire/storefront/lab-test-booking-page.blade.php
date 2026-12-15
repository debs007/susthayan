<div class="mx-auto max-w-3xl px-6 py-10" x-data
     x-on:payment-ready.window="
        var rzp = new Razorpay({
            key: $wire.razorpayKey,
            amount: $wire.amountInPaise,
            currency: 'INR',
            order_id: $wire.razorpayOrderId,
            name: 'Susthayan',
            description: 'Lab Test Booking #' + $wire.orderId,
            handler: function (response) {
                $wire.verifyPayment(response.razorpay_order_id, response.razorpay_payment_id, response.razorpay_signature);
            },
            theme: { color: '#208060' },
        });
        rzp.open();
     ">
    <span class="sf-eyebrow">At-home or at a center</span>
    <h1 class="mt-1 font-display text-3xl font-medium text-forest">Book a <span class="sf-gradient-text">lab test</span></h1>

    {{-- Step progress: the bar fills as each step is completed --}}
    @php $flow = ['test' => 'Test', 'center' => 'Center', 'date' => 'Date & pay']; $at = (int) array_search($step, array_keys($flow), true); @endphp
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

    {{-- Step: choose test --}}
    @if ($step === 'test')
        <div class="mt-6 space-y-8" wire:key="lab-step-test" wire:transition>
            @forelse ($categories as $category)
                @if ($category->labTests->isNotEmpty())
                    <div>
                        <h2 class="font-display text-lg font-medium text-ink">{{ $category->name }}</h2>
                        <div class="sf-reveal mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($category->labTests as $test)
                                <button wire:click="selectTest({{ $test->id }})" class="flex items-center justify-between rounded-xl border border-line bg-surface p-4 text-left hover:border-brand">
                                    <span>
                                        <span class="block text-sm font-medium text-ink">{{ $test->name }}</span>
                                        @if ($test->sample_type)
                                            <span class="block text-xs text-ink-faint">{{ $test->sample_type }}</span>
                                        @endif
                                    </span>
                                    <span class="sf-chip sf-chip-green !text-sm">₹{{ $test->price }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            @empty
                <p class="text-sm text-ink-soft">No lab tests are available right now.</p>
            @endforelse
        </div>
    @endif

    {{-- Step: choose center --}}
    @if ($step === 'center' && $selectedTest)
        <div class="mt-6" wire:key="lab-step-center" wire:transition>
            <button wire:click="backTo('test')" class="sf-press mb-4 rounded-full border border-line px-4 py-1.5 text-sm font-semibold text-ink-soft hover:border-brand hover:text-brand">&larr; Change test</button>
            <p class="text-sm text-ink-soft">{{ $selectedTest->name }}</p>
            <h2 class="mt-1 font-display text-lg font-medium text-ink">Choose a {{ $selectedTest->requires_center_visit ? 'center' : 'home collection center' }}</h2>

            <div class="sf-reveal mt-4 space-y-3">
                @forelse ($centers as $center)
                    <button wire:click="selectCenter({{ $center->id }})" class="flex w-full items-center justify-between rounded-xl border border-line bg-surface p-4 text-left hover:border-brand">
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ $center->name }}</span>
                            <span class="block text-xs text-ink-faint">{{ $center->fullAddress() }}</span>
                        </span>
                        <span class="sf-chip sf-chip-green !text-sm">₹{{ $center->tests->firstWhere('id', $selectedTest->id)?->pivot->price ?? $selectedTest->price }}</span>
                    </button>
                @empty
                    <p class="text-sm text-ink-soft">No centers currently offer this test.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Step: date + confirm --}}
    @if ($step === 'date' && $selectedTest)
        <div class="sf-glass mt-6 rounded-2xl border p-6" wire:key="lab-step-date" wire:transition>
            <button wire:click="backTo('center')" class="sf-press mb-4 rounded-full border border-line px-4 py-1.5 text-sm font-semibold text-ink-soft hover:border-brand hover:text-brand">&larr; Change center</button>
            <h2 class="font-display text-lg font-medium text-ink">Choose a date</h2>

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
