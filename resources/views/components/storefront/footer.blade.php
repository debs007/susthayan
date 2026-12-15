<footer class="relative mt-24 px-3 pb-3 sm:px-5 sm:pb-5">
    <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-gradient-to-br from-forest via-leaf-800 to-leaf-950 text-white shadow-2xl shadow-forest/30">
        {{-- Soft green light pooling in the corners --}}
        <span class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-[radial-gradient(closest-side,rgb(139_232_188/0.35),transparent)]" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-28 right-0 h-80 w-80 rounded-full bg-[radial-gradient(closest-side,rgb(195_236_122/0.22),transparent)]" aria-hidden="true"></span>
        <span class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-mint/70 to-transparent" aria-hidden="true"></span>

        <div class="relative px-6 py-14 sm:px-10">
            <div class="grid grid-cols-2 gap-10 md:grid-cols-4">
                <div class="col-span-2 md:col-span-1">
                    <p class="font-display text-2xl font-semibold">Susthayan</p>
                    <p class="mt-3 max-w-xs text-sm text-white/70">Your health, our priority. Medicines, lab tests, and doctor consultations, all in one place.</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-mint backdrop-blur">100% genuine</span>
                        <span class="rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-lime backdrop-blur">Pharmacist verified</span>
                    </div>
                </div>

                <div>
                    <p class="text-sm font-semibold text-mint">Shop</p>
                    <ul class="mt-3 space-y-2 text-sm text-white/70">
                        <li><a href="{{ route('storefront.categories') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">All categories</a></li>
                        <li><a href="{{ route('storefront.offers') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">Offers &amp; coupons</a></li>
                        <li><a href="{{ route('storefront.lab-tests') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">Lab tests</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-sm font-semibold text-mint">Health</p>
                    <ul class="mt-3 space-y-2 text-sm text-white/70">
                        <li><a href="{{ route('storefront.appointments') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">Book a doctor</a></li>
                        <li><a href="{{ route('storefront.health-articles') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">Health articles</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-sm font-semibold text-mint">Account</p>
                    <ul class="mt-3 space-y-2 text-sm text-white/70">
                        <li><a href="{{ route('storefront.orders') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">Your orders</a></li>
                        <li><a href="{{ route('storefront.account') }}" wire:navigate class="inline-block transition hover:translate-x-1 hover:text-white">Your account</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-6">
                <p class="text-xs text-white/50">&copy; {{ now()->year }} Susthayan. All rights reserved.</p>
                <span class="h-1 w-24 rounded-full bg-gradient-to-r from-lime via-mint to-leaf-500" aria-hidden="true"></span>
            </div>
        </div>
    </div>
</footer>
