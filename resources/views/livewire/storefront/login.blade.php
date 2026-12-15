<div class="mx-auto flex min-h-[70vh] max-w-md flex-col justify-center px-6 py-16">
    <div class="relative">
    <span class="pointer-events-none absolute -inset-6 -z-10 rounded-[2.5rem] bg-[conic-gradient(from_120deg,rgb(195_236_122/0.5),rgb(139_232_188/0.45),rgb(42_154_108/0.35),rgb(195_236_122/0.5))] opacity-60 blur-3xl" aria-hidden="true"></span>
    <div class="sf-glass rounded-3xl border p-8 sm:p-10">
    <div class="flex items-center gap-2.5">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-lime via-leaf-500 to-forest text-white shadow-lg shadow-forest/25">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5c4.8 2.6 7 6.3 6.5 10.3-.4 3.4-3 6-6.5 6.7-3.5-.7-6.1-3.3-6.5-6.7-.5-4 1.7-7.7 6.5-10.3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" /><path d="M12 9v7M8.5 12.5h7" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" /></svg>
        </span>
        <p class="font-display text-2xl font-semibold text-forest">Susthayan</p>
    </div>
    <h1 class="mt-7 font-display text-2xl font-medium text-ink" wire:key="login-title-{{ $step }}">
        {{ $step === 'mobile' ? 'Log in or sign up' : 'Enter the code we sent you' }}
    </h1>
    <p class="mt-2 text-sm text-ink-soft">
        @if ($step === 'mobile')
            We'll text you a one-time code - no password to remember.
        @else
            Sent to +91 {{ $mobile }}.
        @endif
    </p>

    @if ($errorMessage)
        <p class="sf-pop-in mt-6 rounded-xl border border-danger/20 bg-danger/10 px-4 py-3 text-sm text-danger">{{ $errorMessage }}</p>
    @endif

    @if ($step === 'mobile')
        <form wire:submit="requestOtp" class="mt-8 space-y-4" wire:key="login-mobile">
            <div class="flex items-center rounded-xl border border-line bg-white/75 px-4 py-3 transition focus-within:border-leaf-300 focus-within:bg-white focus-within:shadow-[0_0_0_4px_rgb(42_154_108/0.14)]">
                <span class="mr-2 rounded-md bg-leaf-50 px-1.5 py-0.5 text-sm font-semibold text-leaf-700">+91</span>
                <input
                    wire:model="mobile"
                    type="tel"
                    inputmode="numeric"
                    maxlength="10"
                    placeholder="10-digit mobile number"
                    class="w-full !bg-transparent text-sm outline-none !shadow-none"
                    autofocus
                >
            </div>
            @error('mobile') <p class="text-sm text-danger">{{ $message }}</p> @enderror

            <button type="submit" class="w-full rounded-full bg-brand px-7 py-3.5 text-base font-medium text-white hover:bg-brand-hover" wire:loading.attr="disabled" wire:target="requestOtp">
                <span wire:loading.remove wire:target="requestOtp">Send OTP</span>
                <span wire:loading wire:target="requestOtp">Sending code&hellip;</span>
            </button>
        </form>
    @else
        <form wire:submit="verifyOtp" class="sf-pop-in mt-8 space-y-4" wire:key="login-otp">
            <input
                wire:model="code"
                type="text"
                inputmode="numeric"
                placeholder="Enter OTP"
                class="w-full rounded-xl border border-line px-4 py-3 text-center font-display text-2xl tracking-[0.5em] outline-none focus:border-leaf-300"
                autofocus
            >
            @error('code') <p class="text-sm text-danger">{{ $message }}</p> @enderror

            <input
                wire:model="name"
                type="text"
                placeholder="Your name (only needed the first time)"
                class="w-full rounded-xl border border-line px-4 py-3 text-sm outline-none focus:border-brand"
            >

            <button type="submit" class="w-full rounded-full bg-brand px-7 py-3.5 text-base font-medium text-white hover:bg-brand-hover" wire:loading.attr="disabled" wire:target="verifyOtp">
                <span wire:loading.remove wire:target="verifyOtp">Verify &amp; Continue</span>
                <span wire:loading wire:target="verifyOtp">Verifying&hellip;</span>
            </button>

            <button type="button" wire:click="changeNumber" class="w-full text-center text-sm text-ink-soft hover:text-brand">
                Change mobile number
            </button>
        </form>
    @endif
    </div>
    </div>
</div>
