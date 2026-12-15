{{--
    One platform's setup card: 1 app keys · 2 sign in · 3 accounts · 4 checks.
    Expects $p ('google'|'meta'), $c (MarketingConnection), $lists, $redirectUri.
--}}
@php
    $isGoogle = $p === 'google';
    $name = $isGoogle ? 'Google' : 'Facebook & Instagram';
    $short = $isGoogle ? 'Google' : 'Facebook';
    $checks = $c->setting('checks') ?? [];
    $step1 = $c->hasKeys();
    $step2 = $step1 && $c->isConnected();
    $step3 = $step2 && ($isGoogle ? ($c->setting('search_console_site') || $c->setting('analytics_property') || $c->setting('ads_customer_id')) : ($c->setting('ad_account_id') && $c->setting('page_id')));
    $step4 = $step3 && $checks && collect($checks)->every(fn ($ch) => $ch['ok'] !== false);
    $open = ! $step1 ? 1 : (! $step2 ? 2 : (! $step3 ? 3 : 4));
    $steps = [1 => ['App keys', $step1], 2 => ['Sign in', $step2], 3 => ['Accounts', $step3], 4 => ['Checks', $step4]];
    $errors_ = $lists['errors'] ?? [];
@endphp

<section class="rounded-xl border border-border bg-canvas-raised" x-data="{ open: {{ $open }} }">
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br {{ $isGoogle ? 'from-primary-400 to-primary-600' : 'from-mint-400 to-primary-700' }} font-display text-lg font-bold text-white shadow-md shadow-primary-900/15" aria-hidden="true">{{ $isGoogle ? 'G' : 'f' }}</span>
            <div>
                <h3 class="font-display text-lg font-semibold leading-tight">{{ $name }}</h3>
                <p class="text-xs text-ink-muted">{{ $isGoogle ? 'Search Console, Analytics and Google Ads - one sign-in.' : 'Ads on Facebook and Instagram from your own ad account.' }}</p>
            </div>
        </div>
        @if ($step2)
            <span class="badge badge-plain badge-dot badge-emerald">Connected</span>
        @elseif ($step1)
            <span class="badge badge-plain badge-dot badge-amber">Keys saved</span>
        @else
            <span class="badge badge-plain badge-dot badge-sage">Not set up</span>
        @endif
    </header>

    {{-- Progress --}}
    <ol class="grid grid-cols-4 gap-1 px-5 pt-4" aria-label="Setup progress">
        @foreach ($steps as $n => [$label, $done])
            <li>
                <button type="button" @click="open = {{ $n }}" class="group flex w-full flex-col items-start gap-1.5 text-left">
                    <span class="h-1.5 w-full rounded-full {{ $done ? 'bg-primary-500' : 'bg-primary-900/10' }}" :class="open === {{ $n }} && 'ring-2 ring-primary-300 ring-offset-1'"></span>
                    <span class="flex items-center gap-1 text-[11px] font-semibold {{ $done ? 'text-primary-700' : 'text-ink-muted' }}">
                        @if ($done)
                            <svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5" aria-hidden="true"><path d="m5 12 5 5 9-10" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @else
                            <span class="font-code">{{ $n }}</span>
                        @endif
                        {{ $label }}
                    </span>
                </button>
            </li>
        @endforeach
    </ol>

    <div class="divide-y divide-border">
        {{-- 1. App keys --------------------------------------------------- --}}
        <div class="px-5 py-4">
            <button type="button" @click="open = open === 1 ? 0 : 1" class="flex w-full items-center justify-between text-left">
                <span class="font-display text-sm font-semibold">1 · App keys <span class="font-body text-xs font-normal text-ink-muted">- pasted once</span></span>
                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 text-ink-muted transition" :class="open === 1 && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div x-show="open === 1" x-cloak class="mt-4 space-y-4">
                <details class="rounded-lg border border-border bg-white/60 px-4 py-3 text-sm" @if (! $step1) open @endif>
                    <summary class="cursor-pointer font-semibold text-primary-700">Where do I get these? (about 10 minutes, one time)</summary>
                    @if ($isGoogle)
                        <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-ink">
                            <li>Open <a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">Google Cloud Console</a> and create a project (e.g. "Susthayan marketing").</li>
                            <li>In <a href="https://console.cloud.google.com/apis/library" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">APIs &amp; Services → Library</a>, enable: <b>Google Search Console API</b>, <b>Google Analytics Admin API</b>, <b>Google Analytics Data API</b> and (for ads) <b>Google Ads API</b>.</li>
                            <li>Set up the <b>OAuth consent screen</b> (External is fine) and add your Google email as a test user.</li>
                            <li>Go to <b>Credentials → Create credentials → OAuth client ID → Web application</b>. Under <b>Authorized redirect URIs</b> add the address below, then copy the Client ID and Client secret here.</li>
                            <li>For Google Ads only: in Google Ads open <b>Admin → API Center</b> (needs a manager account), copy the <b>developer token</b> and apply for <b>Basic access</b>. If you'll sign in through a manager account, also enter its ID.</li>
                        </ol>
                    @else
                        <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-ink">
                            <li>Open <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener" class="font-semibold text-primary-600 underline">Meta for Developers → My apps</a> and create an app with the use case <b>"Create &amp; manage ads with Marketing API"</b>.</li>
                            <li>In <b>App settings → Basic</b>, copy the <b>App ID</b> and <b>App secret</b>, add your website domain under App domains, and add your privacy policy link.</li>
                            <li>In <b>Facebook Login (for Business) → Settings</b>, add the address below to <b>Valid OAuth Redirect URIs</b>.</li>
                            <li>The Facebook account you'll connect must be an admin of this app, of your ad account and of your Page. Using it only for your own ad account doesn't need App Review.</li>
                            <li>Optional: if you created a Login for Business <b>configuration</b>, paste its Configuration ID.</li>
                        </ol>
                    @endif
                </details>

                <div x-data="{ copied: false }">
                    <label class="mb-1 block text-xs font-medium text-ink-muted">Redirect address to paste into {{ $short }}</label>
                    <div class="flex items-center gap-2">
                        <input type="text" readonly value="{{ $redirectUri }}" class="w-full rounded-lg border border-border bg-white/70 px-3 py-2 font-code text-xs" @focus="$el.select()">
                        <button type="button" @click="navigator.clipboard.writeText(@js($redirectUri)); copied = true; setTimeout(() => copied = false, 1500)" class="whitespace-nowrap rounded-lg border border-border px-3 py-2 text-xs font-semibold text-primary-700" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                    </div>
                    @if (! str_starts_with($redirectUri, 'https://'))
                        <p class="mt-1 text-[11px] text-honey-600">{{ $short }} needs an https:// address - open this page on your live https site (set APP_URL to it).</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.marketing.connections.keys', $p) }}" class="grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-ink-muted">{{ $isGoogle ? 'Client ID' : 'App ID' }}</label>
                        <input name="client_id" value="{{ old('client_id', $c->credential('client_id')) }}" required class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm" autocomplete="off">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-ink-muted">{{ $isGoogle ? 'Client secret' : 'App secret' }}</label>
                        <input name="client_secret" type="password" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm" autocomplete="new-password" placeholder="{{ $c->credential('client_secret') ? 'Saved - leave blank to keep' : '' }}">
                    </div>
                    @if ($isGoogle)
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-muted">Google Ads developer token <span class="text-ink-muted/70">(for ads)</span></label>
                            <input name="developer_token" type="password" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm" autocomplete="new-password" placeholder="{{ $c->credential('developer_token') ? 'Saved - leave blank to keep' : '' }}">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink-muted">Manager account ID <span class="text-ink-muted/70">(optional)</span></label>
                            <input name="login_customer_id" value="{{ old('login_customer_id', $c->credential('login_customer_id')) }}" placeholder="123-456-7890" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                        </div>
                    @else
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink-muted">Login for Business configuration ID <span class="text-ink-muted/70">(optional)</span></label>
                            <input name="config_id" value="{{ old('config_id', $c->credential('config_id')) }}" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm">
                        </div>
                    @endif
                    <details class="sm:col-span-2 text-xs">
                        <summary class="cursor-pointer text-ink-muted">Advanced: API version</summary>
                        <div class="mt-2 flex items-center gap-2">
                            <input name="api_version" value="{{ old('api_version', $c->setting($isGoogle ? 'ads_api_version' : 'api_version')) }}" placeholder="{{ $isGoogle ? \App\Services\Marketing\GoogleClient::DEFAULT_ADS_VERSION : \App\Services\Marketing\MetaClient::DEFAULT_VERSION }}" class="w-32 rounded-lg border border-border bg-white/80 px-3 py-1.5 text-sm">
                            <span class="text-ink-muted">Leave blank to use {{ $isGoogle ? \App\Services\Marketing\GoogleClient::DEFAULT_ADS_VERSION : \App\Services\Marketing\MetaClient::DEFAULT_VERSION }}. Only change it when {{ $short }} retires that version.</span>
                        </div>
                    </details>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Save keys</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. Sign in ----------------------------------------------------- --}}
        <div class="px-5 py-4">
            <button type="button" @click="open = open === 2 ? 0 : 2" class="flex w-full items-center justify-between text-left">
                <span class="font-display text-sm font-semibold">2 · Sign in</span>
                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 text-ink-muted transition" :class="open === 2 && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div x-show="open === 2" x-cloak class="mt-4">
                @if (! $step1)
                    <p class="text-sm text-ink-muted">Save the app keys in step 1 first.</p>
                @elseif ($step2)
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm">
                            Connected as <b>{{ $c->account_name ?: 'your '.$short.' account' }}</b>
                            <span class="text-xs text-ink-muted">· {{ $c->connected_at?->format('d M Y') }}{{ $c->connectedBy ? ' by '.$c->connectedBy->name : '' }}</span>
                            @if (! $isGoogle && $c->token_expires_at)
                                <span class="mt-1 block text-xs {{ $c->tokenExpiringSoon() ? 'font-semibold text-honey-600' : 'text-ink-muted' }}">Facebook sign-ins last about 60 days - this one is valid until {{ $c->token_expires_at->format('d M Y') }}.</span>
                            @endif
                        </p>
                        <div class="flex gap-2">
                            <a href="{{ route('admin.marketing.connections.connect', $p) }}" class="rounded-lg border border-border px-3 py-2 text-xs font-semibold text-primary-700">Reconnect</a>
                            <form method="POST" action="{{ route('admin.marketing.connections.disconnect', $p) }}" onsubmit="return confirm('Disconnect {{ $short }}? Campaigns already on {{ $short }} keep running until you pause them there.')">
                                @csrf
                                <button type="submit" class="rounded-lg border border-border px-3 py-2 text-xs font-semibold text-danger-600">Disconnect</button>
                            </form>
                        </div>
                    </div>
                @else
                    <p class="mb-3 text-sm text-ink-muted">You'll go to {{ $short }}, sign in with the account that manages your {{ $isGoogle ? 'website and ads' : 'ad account and Page' }}, click <b>Allow</b>, and come straight back here.</p>
                    <a href="{{ route('admin.marketing.connections.connect', $p) }}" class="inline-flex items-center gap-2 rounded-lg bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white">
                        Connect {{ $short }}
                        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                @endif
                @if ($c->last_error)
                    <p class="mt-3 rounded-lg border border-danger-200 bg-danger-50 px-3 py-2 text-xs text-danger-700">{{ $c->last_error }}</p>
                @endif
            </div>
        </div>

        {{-- 3. Accounts ---------------------------------------------------- --}}
        <div class="px-5 py-4">
            <button type="button" @click="open = open === 3 ? 0 : 3" class="flex w-full items-center justify-between text-left">
                <span class="font-display text-sm font-semibold">3 · Choose accounts</span>
                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 text-ink-muted transition" :class="open === 3 && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div x-show="open === 3" x-cloak class="mt-4">
                @if (! $step2)
                    <p class="text-sm text-ink-muted">Sign in (step 2) and your accounts will appear here to pick from.</p>
                @else
                    <form method="POST" action="{{ route('admin.marketing.connections.accounts', $p) }}" class="space-y-3">
                        @csrf
                        @php
                            $fields = $isGoogle ? [
                                ['search_console_site', 'Website in Search Console', $lists['sites'] ?? [], 'url', 'url', $c->setting('search_console_site'), 'sites', 'For the SEO numbers in Analytics. Not listed? Add and verify your site in Search Console first (codes below).'],
                                ['analytics_property', 'Google Analytics property', $lists['analytics'] ?? [], 'id', 'name', $c->setting('analytics_property'), 'analytics', 'Optional - for visitor numbers.'],
                                ['ads_customer_id', 'Google Ads account', $lists['ads'] ?? [], 'id', 'name', $c->setting('ads_customer_id'), 'ads', filled($c->credential('developer_token')) ? 'Where Google campaigns are created.' : 'Add a developer token in step 1 to use Google Ads.'],
                            ] : [
                                ['ad_account_id', 'Ad account', $lists['ad_accounts'] ?? [], 'id', 'name', $c->setting('ad_account_id'), 'ad_accounts', 'Where campaigns are created and billed.'],
                                ['page_id', 'Facebook Page', $lists['pages'] ?? [], 'id', 'name', $c->setting('page_id'), 'pages', 'Your ads appear as posts from this Page (and its Instagram account).'],
                            ];
                        @endphp
                        @foreach ($fields as [$field, $label, $options, $valueKey, $labelKey, $current, $listKey, $hint])
                            <div>
                                <label class="mb-1 block text-xs font-medium text-ink-muted" for="{{ $p }}-{{ $field }}">{{ $label }}</label>
                                <select id="{{ $p }}-{{ $field }}" name="{{ $field }}" class="w-full rounded-lg border border-border bg-white/80 px-3 py-2 text-sm" @disabled($field === 'ads_customer_id' && blank($c->credential('developer_token')))>
                                    <option value="">- None -</option>
                                    @foreach ($options as $option)
                                        <option value="{{ $option[$valueKey] }}" @selected($current === $option[$valueKey]) @if (isset($option['active']) && ! $option['active']) disabled @endif>
                                            {{ $option[$labelKey] }}{{ isset($option['currency']) && $option['currency'] ? ' · '.$option['currency'] : '' }}{{ $field === 'ads_customer_id' ? ' · '.\App\Services\Marketing\GoogleClient::formatCustomerId($option['id']) : '' }}{{ isset($option['permission']) && $option['permission'] === 'siteUnverifiedUser' ? ' (not verified)' : '' }}{{ isset($option['active']) && ! $option['active'] ? ' (not active)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @if (isset($errors_[$listKey]))
                                    <p class="mt-1 text-[11px] text-danger-600">{{ $errors_[$listKey] }}</p>
                                @else
                                    <p class="mt-1 text-[11px] text-ink-muted">{{ $hint }}</p>
                                @endif
                            </div>
                        @endforeach
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Save &amp; check</button>
                            <a href="{{ route('admin.marketing.connections.index', ['reload' => 1]) }}" class="text-xs font-semibold text-primary-600">Reload lists</a>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        {{-- 4. Checks ------------------------------------------------------ --}}
        <div class="px-5 py-4">
            <button type="button" @click="open = open === 4 ? 0 : 4" class="flex w-full items-center justify-between text-left">
                <span class="font-display text-sm font-semibold">4 · Checks</span>
                <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4 text-ink-muted transition" :class="open === 4 && 'rotate-180'"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div x-show="open === 4" x-cloak class="mt-4 space-y-4">
                @if ($checks)
                    <ul class="space-y-2">
                        @foreach ($checks as $check)
                            <li class="flex items-start gap-2.5 text-sm">
                                @if ($check['ok'] === true)
                                    <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-success-50 text-success-600" title="OK"><svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5"><path d="m5 12 5 5 9-10" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                @elseif ($check['ok'] === false)
                                    <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-danger-50 text-danger-600" title="Problem"><svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5"><path d="M7 7l10 10M17 7 7 17" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></span>
                                @else
                                    <span class="mt-0.5 flex h-5 w-5 flex-shrink-0 items-center justify-center rounded-full bg-sage-50 text-sage-600" title="Not set up"><svg viewBox="0 0 24 24" fill="none" class="h-3.5 w-3.5"><path d="M7 12h10" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg></span>
                                @endif
                                <span><b class="font-semibold">{{ $check['label'] }}</b> <span class="text-ink-muted">- {{ $check['detail'] }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="text-[11px] text-ink-muted">Last checked {{ \Carbon\Carbon::parse($c->setting('checked_at'))->diffForHumans() }}.</p>
                @else
                    <p class="text-sm text-ink-muted">Checks run automatically after you sign in and pick accounts.</p>
                @endif

                <form method="POST" action="{{ route('admin.marketing.connections.checks', $p) }}" class="space-y-3 rounded-lg border border-border bg-white/60 p-3">
                    @csrf
                    <label class="flex items-start gap-2 text-xs">
                        <input type="hidden" name="pharmacy_certified" value="0">
                        <input type="checkbox" name="pharmacy_certified" value="1" class="mt-0.5 rounded border-border text-primary-600" @checked($c->setting('pharmacy_certified'))>
                        <span>
                            @if ($isGoogle)
                                We're <b>LegitScript-certified</b> and Google has approved us for online pharmacy ads in India.
                            @else
                                We're <b>LegitScript-certified</b> and Meta has given us written permission to run online pharmacy ads.
                            @endif
                            <span class="block text-ink-muted">Without this, pharmacy ads are likely to be rejected and the ad account can be restricted.</span>
                        </span>
                    </label>
                    <button type="submit" class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold text-primary-700" @disabled(! $step2)>Save &amp; run checks</button>
                </form>
            </div>
        </div>
    </div>
</section>
