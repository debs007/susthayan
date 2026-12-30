<x-layouts.guest title="Claude connector">
    @if (($reason ?? null) === 'disabled')
        <h1 class="font-display text-2xl font-semibold text-ink">Claude connector is off</h1>
        <p class="mt-2 text-sm text-ink-muted">This pharmacy system isn't accepting Claude connections right now. A Super Admin can switch it on - see Admin &rsaquo; Claude connector for the steps.</p>
    @else
        <h1 class="font-display text-2xl font-semibold text-ink">Super Admins only</h1>
        <p class="mt-2 text-sm text-ink-muted">
            Only an active Super Admin can connect Claude to the admin system.
            @if (! empty($user))
                You're signed in as <span class="font-medium text-ink">{{ $user->name }}</span>, who isn't one.
            @endif
        </p>
        @if (! empty($user))
            <form method="POST" action="{{ route('logout') }}" class="mt-6">
                @csrf
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-600">Sign out and use another account</button>
            </form>
            <p class="mt-3 text-xs text-ink-muted">Then start the connection again from Claude.</p>
        @endif
    @endif
</x-layouts.guest>
