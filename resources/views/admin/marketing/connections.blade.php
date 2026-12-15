<x-layouts.app title="Marketing connections">
    <x-portal.page-header
        title="Connect Google & Facebook"
        highlight="Connect"
        subtitle="Set this up once. After that, search & website numbers appear in Analytics and you can launch ads from Marketing → Campaigns."
    >
        <x-slot:actions>
            <a href="{{ route('admin.marketing.campaigns.index') }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">Campaigns &rarr;</a>
        </x-slot:actions>
    </x-portal.page-header>

    @if (session('success'))
        <div class="mb-6 rounded-lg border border-success-200 bg-success-50 px-4 py-2.5 text-sm text-success-600">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-danger-200 bg-danger-50 px-4 py-2.5 text-sm text-danger-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid items-start gap-6 xl:grid-cols-2">
        @include('admin.marketing._provider', ['p' => 'google', 'c' => $google, 'lists' => $googleLists, 'redirectUri' => $redirectUris['google']])
        @include('admin.marketing._provider', ['p' => 'meta', 'c' => $meta, 'lists' => $metaLists, 'redirectUri' => $redirectUris['meta']])
    </div>

    {{-- Website ------------------------------------------------------------ --}}
    <section class="mt-6 rounded-xl border border-border bg-canvas-raised p-5">
        <h3 class="font-display text-lg font-semibold">Your website</h3>
        <p class="mb-4 text-xs text-ink-muted">Google and Meta ask you to prove you own the website. Paste the code they give you (or their whole &lt;meta&gt; tag) - it's added to every page automatically.</p>

        <div class="grid gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.marketing.connections.website') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Google Search Console - HTML tag code</label>
                    <input name="google_site_verification" value="{{ old('google_site_verification', $google->setting('site_verification')) }}" placeholder='<meta name="google-site-verification" content="...">' class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 font-code text-xs">
                    <p class="mt-1 text-[11px] text-ink-muted">Search Console → Add property → URL prefix → your website → <b>HTML tag</b>. Paste, save here, then click Verify there.</p>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Meta domain verification code</label>
                    <input name="facebook_domain_verification" value="{{ old('facebook_domain_verification', $meta->setting('domain_verification')) }}" placeholder='<meta name="facebook-domain-verification" content="...">' class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 font-code text-xs">
                    <p class="mt-1 text-[11px] text-ink-muted">Business settings → Brand safety → Domains → Add → <b>Meta-tag verification</b>.</p>
                </div>
                <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Save codes</button>
            </form>

            <div class="space-y-3 text-sm">
                <div class="rounded-lg border border-border bg-white/60 p-4">
                    <p class="font-semibold">Sitemap</p>
                    <p class="mt-1 text-xs text-ink-muted">A list of every product and category page, so Google finds them all. Updated automatically.</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <a href="{{ $sitemapUrl }}" target="_blank" rel="noopener" class="font-code text-xs text-primary-600 underline">{{ $sitemapUrl }}</a>
                        <form method="POST" action="{{ route('admin.marketing.connections.sitemap') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700" @disabled(! $google->setting('search_console_site'))>Send to Google</button>
                        </form>
                    </div>
                    @if ($google->setting('sitemap_submitted_at'))
                        <p class="mt-1 text-[11px] text-ink-muted">Last sent {{ \Carbon\Carbon::parse($google->setting('sitemap_submitted_at'))->diffForHumans() }}.</p>
                    @elseif (! $google->setting('search_console_site'))
                        <p class="mt-1 text-[11px] text-ink-muted">Connect Google and pick your website first.</p>
                    @endif
                </div>
                <div class="rounded-lg border border-border bg-white/60 p-4">
                    <p class="font-semibold">What isn't shared</p>
                    <p class="mt-1 text-xs text-ink-muted">Customer names, phone numbers and what they buy never leave this system. Ads target areas (pincodes and cities), not people, and sales from ads are counted here from the link they clicked - nothing is sent back to Google or Meta.</p>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>
