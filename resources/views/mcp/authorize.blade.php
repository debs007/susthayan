{{-- Passport consent screen for the Claude connector (see AppServiceProvider::bootClaudeConnector). --}}
@php
    $redirectUri = request()->query('redirect_uri', $client->redirect_uris[0] ?? null);
    $redirectHost = $redirectUri ? parse_url($redirectUri, PHP_URL_HOST) : null;
    $looksLikeClaude = $redirectHost && (in_array($redirectHost, ['claude.ai', 'claude.com'], true) || in_array($redirectHost, ['localhost', '127.0.0.1'], true));
@endphp
<x-layouts.guest title="Connect Claude">
    <h1 class="font-display text-2xl font-semibold text-ink">Connect <span class="hl">{{ $client->name }}</span></h1>
    <p class="mt-1.5 text-sm text-ink-muted">wants full access to the Susthayan admin system, as you.</p>

    <div class="mt-6 space-y-4 text-sm">
        <div class="rounded-lg border border-border bg-canvas-raised px-4 py-3">
            <p class="text-xs uppercase tracking-wide text-ink-muted">Signed in as</p>
            <p class="font-medium">{{ $user->name }}</p>
            <p class="text-xs text-ink-muted">{{ $user->email ?: '+91 '.$user->mobile }} &middot; Super Admin</p>
        </div>

        <div class="rounded-lg border border-honey-500/30 bg-honey-50 px-4 py-3 text-honey-800">
            <p class="font-medium">It will be able to do anything you can in the admin portal:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                <li>read all data - customers, orders, stock, prescriptions, finances, reports</li>
                <li>create orders and customers, change order status, assign stores</li>
                <li>change products, prices and head office stock; raise and receive purchase orders</li>
                <li>add staff and change roles, release settlements, run ad campaigns</li>
            </ul>
            <p class="mt-2 text-xs">Every action is recorded in Admin &rsaquo; Claude connector, and you can disconnect it there at any time.</p>
        </div>

        @if ($redirectUri)
            <p class="text-xs text-ink-muted">
                After approving you'll be sent back to <span class="break-all font-code text-ink">{{ $redirectUri }}</span>
                @unless ($looksLikeClaude)
                    <span class="mt-1 block font-medium text-danger-600">That isn't a claude.ai or claude.com address. Only approve if you started this connection yourself.</span>
                @endunless
            </p>
        @endif
    </div>

    <div class="mt-8 flex gap-3">
        <form method="POST" action="{{ route('passport.authorizations.deny') }}" class="flex-1">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="w-full rounded-lg border border-border px-4 py-2.5 text-sm font-medium text-ink hover:bg-canvas">Cancel</button>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.approve') }}" class="flex-1" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Connecting...';">
            @csrf
            <input type="hidden" name="state" value="">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="w-full rounded-lg bg-primary-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-600">Approve</button>
        </form>
    </div>
</x-layouts.guest>
