<?php

namespace App\Http\Controllers\Web\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\MarketingConnection;
use App\Services\Marketing\ConnectionChecks;
use App\Services\Marketing\GoogleClient;
use App\Services\Marketing\MarketingApiException;
use App\Services\Marketing\MetaClient;
use App\Services\Marketing\VerificationTags;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Marketing → Connections: a four-step setup per platform.
 *   1. App keys (pasted once)   2. Sign in   3. Pick accounts   4. Checks
 */
class ConnectionController extends Controller
{
    public function index(Request $request): View
    {
        $google = MarketingConnection::for(MarketingConnection::GOOGLE);
        $meta = MarketingConnection::for(MarketingConnection::META);

        return view('admin.marketing.connections', [
            'google' => $google,
            'meta' => $meta,
            'googleLists' => $this->lists($google, $request->boolean('reload')),
            'metaLists' => $this->lists($meta, $request->boolean('reload')),
            'redirectUris' => [
                'google' => $this->redirectUri('google'),
                'meta' => $this->redirectUri('meta'),
            ],
            'sitemapUrl' => url('/sitemap.xml'),
        ]);
    }

    /** Step 1: app keys. Secrets left blank keep their saved value. */
    public function saveKeys(Request $request, string $provider): RedirectResponse
    {
        $connection = MarketingConnection::for($provider);
        $hasSecret = filled($connection->credential('client_secret'));

        $data = $request->validate($provider === 'google' ? [
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => [$hasSecret ? 'nullable' : 'required', 'string', 'max:255'],
            'developer_token' => ['nullable', 'string', 'max:100'],
            'login_customer_id' => ['nullable', 'regex:/^[\d\-\s]{10,13}$/'],
            'api_version' => ['nullable', 'regex:/^v\d{2,3}$/'],
        ] : [
            'client_id' => ['required', 'regex:/^\d{5,25}$/'],
            'client_secret' => [$hasSecret ? 'nullable' : 'required', 'string', 'max:255'],
            'config_id' => ['nullable', 'regex:/^\d{5,25}$/'],
            'api_version' => ['nullable', 'regex:/^v\d{2,3}\.0$/'],
        ], [
            'client_id.regex' => 'The App ID is the number shown at the top of your Meta app dashboard.',
            'login_customer_id.regex' => 'Use the 10-digit manager account ID, like 123-456-7890.',
            'api_version.regex' => $provider === 'google' ? 'Use a version like v26.' : 'Use a version like v27.0.',
        ]);

        $credentials = $connection->credentials ?? [];
        foreach (['client_id', 'client_secret', 'developer_token', 'login_customer_id', 'config_id'] as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            if (in_array($key, ['client_secret', 'developer_token'], true) && blank($data[$key])) {
                continue; // keep the saved secret
            }
            $credentials[$key] = filled($data[$key]) ? trim($data[$key]) : null;
        }

        // Changing the app means the old sign-in belongs to a different app.
        $appChanged = ($connection->credential('client_id') !== null) && $connection->credential('client_id') !== $credentials['client_id'];
        $connection->credentials = $credentials;
        $connection->mergeSettings([$provider === 'google' ? 'ads_api_version' : 'api_version' => $data['api_version'] ?? null]);
        $connection->save();

        if ($appChanged) {
            $connection->disconnect();
        }

        return redirect()->route('admin.marketing.connections.index')
            ->with('success', ($provider === 'google' ? 'Google' : 'Facebook').' app keys saved. Next: sign in (step 2).');
    }

    /** Step 2: off to Google / Facebook to sign in and allow access. */
    public function connect(Request $request, string $provider): RedirectResponse
    {
        $connection = MarketingConnection::for($provider);
        if (! $connection->hasKeys()) {
            return back()->withErrors(['marketing' => 'Save the app keys in step 1 first.']);
        }

        $state = Str::random(40);
        $request->session()->put("marketing_oauth_state.{$provider}", $state);

        $url = $provider === 'google'
            ? (new GoogleClient($connection))->authUrl($this->redirectUri('google'), $state)
            : (new MetaClient($connection))->authUrl($this->redirectUri('meta'), $state);

        return redirect()->away($url);
    }

    public function callback(Request $request, string $provider, ConnectionChecks $checks): RedirectResponse
    {
        $connection = MarketingConnection::for($provider);
        $expected = $request->session()->pull("marketing_oauth_state.{$provider}");
        $name = $provider === 'google' ? 'Google' : 'Facebook';

        if ($request->filled('error')) {
            return redirect()->route('admin.marketing.connections.index')
                ->withErrors(['marketing' => "{$name} sign-in was cancelled".($request->query('error_description') ? ': '.$request->query('error_description') : '.')]);
        }

        if (! $expected || ! hash_equals($expected, (string) $request->query('state')) || ! $request->filled('code')) {
            return redirect()->route('admin.marketing.connections.index')
                ->withErrors(['marketing' => "The {$name} sign-in link expired or was opened twice. Click Connect again."]);
        }

        try {
            if ($provider === 'google') {
                (new GoogleClient($connection))->connect($request->query('code'), $this->redirectUri('google'), $request->user()->id);
            } else {
                (new MetaClient($connection))->connect($request->query('code'), $this->redirectUri('meta'), $request->user()->id);
            }
        } catch (MarketingApiException $e) {
            $connection->forceFill(['last_error' => $e->getMessage()])->save();

            return redirect()->route('admin.marketing.connections.index')->withErrors(['marketing' => $e->getMessage()]);
        }

        $this->forgetLists($connection);
        $checks->run($connection->refresh());

        return redirect()->route('admin.marketing.connections.index')
            ->with('success', "{$name} connected. Next: pick your accounts (step 3).");
    }

    /** Step 3: which website / property / ad account / Page to use. */
    public function saveAccounts(Request $request, string $provider, ConnectionChecks $checks): RedirectResponse
    {
        $connection = MarketingConnection::for($provider);
        $lists = $this->lists($connection, false);

        if ($provider === 'google') {
            $data = $request->validate([
                'search_console_site' => ['nullable', 'string', 'max:255'],
                'analytics_property' => ['nullable', 'regex:/^properties\/\d+$/'],
                'ads_customer_id' => ['nullable', 'regex:/^\d{10}$/'],
            ]);
            $customer = collect($lists['ads'] ?? [])->firstWhere('id', $data['ads_customer_id'] ?? null);
            $connection->mergeSettings([
                'search_console_site' => $data['search_console_site'] ?? null,
                'analytics_property' => $data['analytics_property'] ?? null,
                'analytics_property_name' => collect($lists['analytics'] ?? [])->firstWhere('id', $data['analytics_property'] ?? null)['name'] ?? null,
                'ads_customer_id' => $data['ads_customer_id'] ?? null,
                'ads_customer_name' => $customer['name'] ?? null,
                'ads_currency' => $customer['currency'] ?? null,
            ]);
        } else {
            $data = $request->validate([
                'ad_account_id' => ['nullable', 'regex:/^act_\d+$/'],
                'page_id' => ['nullable', 'regex:/^\d+$/'],
            ]);
            $account = collect($lists['ad_accounts'] ?? [])->firstWhere('id', $data['ad_account_id'] ?? null);
            $connection->mergeSettings([
                'ad_account_id' => $data['ad_account_id'] ?? null,
                'ad_account_name' => $account['name'] ?? null,
                'ad_account_currency' => $account['currency'] ?? null,
                'page_id' => $data['page_id'] ?? null,
                'page_name' => collect($lists['pages'] ?? [])->firstWhere('id', $data['page_id'] ?? null)['name'] ?? null,
            ]);
        }

        $connection->save();
        $checks->run($connection);

        return redirect()->route('admin.marketing.connections.index')
            ->with('success', 'Accounts saved and checked - see step 4.');
    }

    /** Step 4: re-run the checks, and record the healthcare-ads confirmation. */
    public function runChecks(Request $request, string $provider, ConnectionChecks $checks): RedirectResponse
    {
        $connection = MarketingConnection::for($provider);

        if ($request->has('pharmacy_certified')) {
            $connection->mergeSettings(['pharmacy_certified' => $request->boolean('pharmacy_certified')])->save();
        }

        $checks->run($connection);

        return redirect()->route('admin.marketing.connections.index')->with('success', 'Checks finished.');
    }

    public function disconnect(string $provider): RedirectResponse
    {
        $connection = MarketingConnection::for($provider);
        $connection->disconnect();
        $connection->mergeSettings(['checks' => null])->save();
        $this->forgetLists($connection);

        return redirect()->route('admin.marketing.connections.index')
            ->with('success', ($provider === 'google' ? 'Google' : 'Facebook').' disconnected. Your campaigns on the platform keep running until you pause them there.');
    }

    /** Website ownership codes (printed into the shop's <head>). */
    public function saveWebsite(Request $request): RedirectResponse
    {
        $request->validate([
            'google_site_verification' => ['nullable', 'string', 'max:500'],
            'facebook_domain_verification' => ['nullable', 'string', 'max:500'],
        ]);

        $errors = [];
        foreach (['google_site_verification' => [MarketingConnection::GOOGLE, 'site_verification'], 'facebook_domain_verification' => [MarketingConnection::META, 'domain_verification']] as $field => [$provider, $key]) {
            $raw = $request->input($field);
            $code = VerificationTags::extract($raw);
            if (filled($raw) && ! $code) {
                $errors[$field] = 'Paste the code (or the whole <meta> tag) exactly as shown.';

                continue;
            }
            MarketingConnection::for($provider)->mergeSettings([$key => $code])->save();
        }
        VerificationTags::forget();

        if ($errors) {
            return back()->withErrors($errors)->withInput();
        }

        return redirect()->route('admin.marketing.connections.index')
            ->with('success', 'Verification codes saved - they\'re now on every page of the website. Go back to Google / Meta and click Verify.');
    }

    public function submitSitemap(): RedirectResponse
    {
        $connection = MarketingConnection::for(MarketingConnection::GOOGLE);
        $site = $connection->setting('search_console_site');

        if (! $site) {
            return back()->withErrors(['marketing' => 'Connect Google and pick your website in Search Console (step 3) first.']);
        }

        try {
            (new GoogleClient($connection))->submitSitemap($site, url('/sitemap.xml'));
        } catch (MarketingApiException $e) {
            return back()->withErrors(['marketing' => $e->getMessage()]);
        }

        $connection->mergeSettings(['sitemap_submitted_at' => now()->toIso8601String()])->save();

        return back()->with('success', 'Sitemap sent to Google Search Console. Google usually reads it within a few days.');
    }

    // ------------------------------------------------------------------

    private function redirectUri(string $provider): string
    {
        return route('admin.marketing.connections.callback', $provider);
    }

    /** Accounts to choose from in step 3 - fetched live, cached 10 minutes. */
    private function lists(MarketingConnection $connection, bool $reload): array
    {
        if (! $connection->isConnected()) {
            return [];
        }

        $key = $this->listsKey($connection);
        if ($reload) {
            Cache::forget($key);
        }

        return Cache::remember($key, 600, function () use ($connection) {
            $out = ['errors' => []];
            $collect = function (string $name, callable $fetch) use (&$out) {
                try {
                    $out[$name] = $fetch();
                } catch (Throwable $e) {
                    $out[$name] = [];
                    $out['errors'][$name] = $e instanceof MarketingApiException ? $e->getMessage() : 'Couldn\'t load: '.$e->getMessage();
                }
            };

            if ($connection->provider === 'google') {
                $client = new GoogleClient($connection);
                $collect('sites', fn () => $client->searchConsoleSites());
                $collect('analytics', fn () => $client->analyticsProperties());
                if (filled($connection->credential('developer_token'))) {
                    $collect('ads', fn () => collect($client->adsCustomers())->reject(fn ($c) => $c['manager'])->values()->all());
                }
            } else {
                $client = new MetaClient($connection);
                $collect('ad_accounts', fn () => $client->adAccounts());
                $collect('pages', fn () => $client->pages());
            }

            return $out;
        });
    }

    private function listsKey(MarketingConnection $connection): string
    {
        return 'marketing.lists.'.$connection->provider.'.'.optional($connection->connected_at)->timestamp;
    }

    private function forgetLists(MarketingConnection $connection): void
    {
        Cache::forget($this->listsKey($connection));
    }
}
