<?php

namespace App\Services\Marketing;

use App\Models\MarketingConnection;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * One Google sign-in covers Search Console, Analytics (GA4) and Google
 * Ads. Plain REST over Laravel's HTTP client - no extra packages.
 */
class GoogleClient
{
    public const string AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const string TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const array SCOPES = [
        'openid',
        'email',
        // Search Console (full, so the sitemap can be submitted for you)
        'https://www.googleapis.com/auth/webmasters',
        'https://www.googleapis.com/auth/analytics.readonly',
        'https://www.googleapis.com/auth/adwords',
    ];

    /** Google Ads API version; override per install in the connection's settings. */
    public const string DEFAULT_ADS_VERSION = 'v26';

    public function __construct(private readonly MarketingConnection $connection) {}

    public static function make(): self
    {
        return new self(MarketingConnection::for(MarketingConnection::GOOGLE));
    }

    public function connection(): MarketingConnection
    {
        return $this->connection;
    }

    // ------------------------------------------------------------------
    // Sign-in
    // ------------------------------------------------------------------

    public function authUrl(string $redirectUri, string $state): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => $this->connection->credential('client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            // A refresh token, so it keeps working without signing in again.
            'access_type' => 'offline',
            'prompt' => 'consent',
            'include_granted_scopes' => 'true',
            'state' => $state,
        ]);
    }

    public function connect(string $code, string $redirectUri, ?int $userId): void
    {
        $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => $this->connection->credential('client_id'),
            'client_secret' => $this->connection->credential('client_secret'),
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);
        $data = $this->decode($response, 'Google sign-in');

        if (empty($data['refresh_token'])) {
            throw new MarketingApiException('Google didn\'t return a refresh token. Remove "Susthayan" from your Google account\'s third-party access (myaccount.google.com/permissions) and connect again.');
        }

        $this->connection->forceFill([
            'tokens' => [
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 3600))->timestamp,
                'scope' => $data['scope'] ?? null,
            ],
            'connected_at' => now(),
            'connected_by' => $userId,
            'last_error' => null,
        ])->save();

        $email = rescue(fn () => $this->get('https://openidconnect.googleapis.com/v1/userinfo')['email'] ?? null, null, false);
        $this->connection->forceFill(['account_name' => $email])->save();
    }

    /** A live access token, refreshed when it's about to expire. */
    public function accessToken(): string
    {
        if (! $this->connection->isConnected()) {
            throw new MarketingApiException('Google isn\'t connected yet - open Marketing → Connections.');
        }

        $expiresAt = (int) $this->connection->token('expires_at', 0);
        if ($expiresAt > now()->addMinutes(2)->timestamp && $this->connection->token('access_token')) {
            return $this->connection->token('access_token');
        }

        $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
            'client_id' => $this->connection->credential('client_id'),
            'client_secret' => $this->connection->credential('client_secret'),
            'refresh_token' => $this->connection->token('refresh_token'),
            'grant_type' => 'refresh_token',
        ]);

        if ($response->failed() && in_array($response->json('error'), ['invalid_grant', 'unauthorized_client'], true)) {
            $this->connection->forceFill(['last_error' => 'Google access was revoked or expired. Connect Google again.'])->save();
            throw new MarketingApiException('Google access was revoked or expired. Open Marketing → Connections and connect Google again.');
        }

        $data = $this->decode($response, 'Google token refresh');
        $this->connection->forceFill([
            'tokens' => array_merge($this->connection->tokens ?? [], [
                'access_token' => $data['access_token'],
                'expires_at' => now()->addSeconds((int) ($data['expires_in'] ?? 3600))->timestamp,
            ]),
        ])->save();

        return $data['access_token'];
    }

    // ------------------------------------------------------------------
    // Search Console
    // ------------------------------------------------------------------

    /** @return array<int, array{url: string, permission: string}> */
    public function searchConsoleSites(): array
    {
        return collect($this->get('https://www.googleapis.com/webmasters/v3/sites')['siteEntry'] ?? [])
            ->map(fn ($s) => ['url' => $s['siteUrl'], 'permission' => $s['permissionLevel'] ?? ''])
            ->sortBy('url')->values()->all();
    }

    /** @return array<int, array{keys: array, clicks: float, impressions: float, ctr: float, position: float}> */
    public function searchAnalytics(string $site, CarbonImmutable $from, CarbonImmutable $to, array $dimensions, int $limit = 100): array
    {
        return $this->post('https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query', [
            'startDate' => $from->toDateString(),
            'endDate' => $to->toDateString(),
            'dimensions' => $dimensions,
            'rowLimit' => $limit,
            'dataState' => 'all',
        ])['rows'] ?? [];
    }

    public function submitSitemap(string $site, string $sitemapUrl): void
    {
        $this->send('put', 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/sitemaps/'.rawurlencode($sitemapUrl));
    }

    // ------------------------------------------------------------------
    // Google Analytics 4
    // ------------------------------------------------------------------

    /** @return array<int, array{id: string, name: string}> e.g. ['id' => 'properties/123', ...] */
    public function analyticsProperties(): array
    {
        $out = [];
        foreach ($this->get('https://analyticsadmin.googleapis.com/v1beta/accountSummaries', ['pageSize' => 200])['accountSummaries'] ?? [] as $account) {
            foreach ($account['propertySummaries'] ?? [] as $property) {
                $out[] = ['id' => $property['property'], 'name' => $property['displayName'].' · '.($account['displayName'] ?? '')];
            }
        }

        return $out;
    }

    /**
     * Rows as [dimension => value, ..., metric => number, ...].
     *
     * @return array<int, array<string, string|float>>
     */
    public function analyticsReport(string $property, CarbonImmutable $from, CarbonImmutable $to, array $dimensions, array $metrics, int $limit = 50): array
    {
        $data = $this->post('https://analyticsdata.googleapis.com/v1beta/'.$property.':runReport', [
            'dateRanges' => [['startDate' => $from->toDateString(), 'endDate' => $to->toDateString()]],
            'dimensions' => array_map(fn ($d) => ['name' => $d], $dimensions),
            'metrics' => array_map(fn ($m) => ['name' => $m], $metrics),
            'orderBys' => [['metric' => ['metricName' => $metrics[0]], 'desc' => true]],
            'limit' => $limit,
        ]);

        return collect($data['rows'] ?? [])->map(function ($row) use ($dimensions, $metrics) {
            $out = [];
            foreach ($dimensions as $i => $d) {
                $out[$d] = $row['dimensionValues'][$i]['value'] ?? '';
            }
            foreach ($metrics as $i => $m) {
                $out[$m] = (float) ($row['metricValues'][$i]['value'] ?? 0);
            }

            return $out;
        })->all();
    }

    // ------------------------------------------------------------------
    // Google Ads
    // ------------------------------------------------------------------

    public function adsVersion(): string
    {
        return (string) ($this->connection->setting('ads_api_version') ?: self::DEFAULT_ADS_VERSION);
    }

    private function adsUrl(string $path): string
    {
        return 'https://googleads.googleapis.com/'.$this->adsVersion().'/'.ltrim($path, '/');
    }

    private function adsHeaders(): array
    {
        $developerToken = $this->connection->credential('developer_token');
        if (blank($developerToken)) {
            throw new MarketingApiException('Add your Google Ads developer token in Marketing → Connections (step 1) first.');
        }

        $headers = ['developer-token' => $developerToken];
        if ($login = preg_replace('/\D/', '', (string) $this->connection->credential('login_customer_id'))) {
            $headers['login-customer-id'] = $login;
        }

        return $headers;
    }

    /** @return array<int, array{id: string, name: string, currency: string, manager: bool}> */
    public function adsCustomers(): array
    {
        $names = $this->send('get', $this->adsUrl('customers:listAccessibleCustomers'), [], $this->adsHeaders())['resourceNames'] ?? [];

        return collect($names)->map(function ($resource) {
            $id = substr($resource, strlen('customers/'));
            $row = rescue(fn () => $this->adsSearch($id, 'SELECT customer.id, customer.descriptive_name, customer.currency_code, customer.manager FROM customer LIMIT 1')[0]['customer'] ?? null, null, false);

            return [
                'id' => $id,
                'name' => ($row['descriptiveName'] ?? '') ?: 'Account '.self::formatCustomerId($id),
                'currency' => $row['currencyCode'] ?? '',
                'manager' => (bool) ($row['manager'] ?? false),
            ];
        })->sortBy('name')->values()->all();
    }

    public function adsSearch(string $customerId, string $query): array
    {
        $rows = [];
        $pageToken = null;
        do {
            $data = $this->send('post', $this->adsUrl('customers/'.self::cleanCustomerId($customerId).'/googleAds:search'), array_filter([
                'query' => $query,
                'pageToken' => $pageToken,
            ]), $this->adsHeaders());
            $rows = array_merge($rows, $data['results'] ?? []);
            $pageToken = $data['nextPageToken'] ?? null;
        } while ($pageToken);

        return $rows;
    }

    public function adsMutate(string $customerId, array $operations, bool $validateOnly = false): array
    {
        return $this->send('post', $this->adsUrl('customers/'.self::cleanCustomerId($customerId).'/googleAds:mutate'), [
            'mutateOperations' => $operations,
            'partialFailure' => false,
            'validateOnly' => $validateOnly,
        ], $this->adsHeaders());
    }

    public function campaignsMutate(string $customerId, array $operations): array
    {
        return $this->send('post', $this->adsUrl('customers/'.self::cleanCustomerId($customerId).'/campaigns:mutate'), [
            'operations' => $operations,
        ], $this->adsHeaders());
    }

    /**
     * Google's own location ids for place names / pincodes.
     *
     * @return array<string, array{resource: string, name: string, type: string}> search term => match
     */
    public function suggestLocations(array $names, string $countryCode = 'IN'): array
    {
        if ($names === []) {
            return [];
        }

        $data = $this->send('post', $this->adsUrl('geoTargetConstants:suggest'), [
            'locale' => 'en',
            'countryCode' => $countryCode,
            'locationNames' => ['names' => array_values($names)],
        ], $this->adsHeaders());

        $out = [];
        foreach ($data['geoTargetConstantSuggestions'] ?? [] as $suggestion) {
            $term = (string) ($suggestion['searchTerm'] ?? '');
            $geo = $suggestion['geoTargetConstant'] ?? null;
            if ($term === '' || ! $geo || isset($out[$term]) || ($geo['status'] ?? 'ENABLED') !== 'ENABLED') {
                continue;
            }
            $out[$term] = [
                'resource' => $geo['resourceName'],
                'name' => $geo['canonicalName'] ?? $geo['name'] ?? $term,
                'type' => $geo['targetType'] ?? '',
            ];
        }

        return $out;
    }

    public static function cleanCustomerId(string $id): string
    {
        return preg_replace('/\D/', '', $id);
    }

    public static function formatCustomerId(string $id): string
    {
        $id = self::cleanCustomerId($id);

        return strlen($id) === 10 ? substr($id, 0, 3).'-'.substr($id, 3, 3).'-'.substr($id, 6) : $id;
    }

    // ------------------------------------------------------------------
    // HTTP
    // ------------------------------------------------------------------

    public function get(string $url, array $query = []): array
    {
        return $this->send('get', $url, $query);
    }

    public function post(string $url, array $body = []): array
    {
        return $this->send('post', $url, $body);
    }

    private function http(): PendingRequest
    {
        return Http::withToken($this->accessToken())->acceptJson()->timeout(30);
    }

    private function send(string $method, string $url, array $data = [], array $headers = []): array
    {
        $request = $this->http()->withHeaders($headers);
        $response = match ($method) {
            'get' => $request->get($url, $data),
            'put' => $request->put($url, $data),
            default => $request->asJson()->post($url, $data),
        };

        return $this->decode($response, 'Google');
    }

    private function decode(Response $response, string $what): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        throw new MarketingApiException(self::errorMessage($response->json() ?? [], $response->status(), $what), $response->json());
    }

    /** The most useful human sentence out of Google's error shapes. */
    public static function errorMessage(array $body, int $status, string $what = 'Google'): string
    {
        // OAuth: {"error": "invalid_grant", "error_description": "..."}
        if (is_string($body['error'] ?? null)) {
            return "{$what}: ".($body['error_description'] ?? $body['error']);
        }

        $error = $body['error'] ?? [];
        $messages = [];
        // Google Ads: details[].errors[].message (+ errorCode)
        foreach ($error['details'] ?? [] as $detail) {
            foreach ($detail['errors'] ?? [] as $e) {
                $code = is_array($e['errorCode'] ?? null) ? implode('.', array_map('strval', array_values($e['errorCode']))) : null;
                $messages[] = trim(($e['message'] ?? '').($code ? " ({$code})" : ''));
            }
        }

        $text = $messages ? implode(' ', array_unique($messages)) : ($error['message'] ?? "request failed with HTTP {$status}");

        if (str_contains($text, 'DEVELOPER_TOKEN_NOT_APPROVED') || str_contains($text, 'only approved for use with test accounts')) {
            $text = 'Your Google Ads developer token is only approved for test accounts. Apply for Basic access in the Google Ads API Center, then try again.';
        } elseif ($status === 403 && str_contains(strtolower($text), 'has not been used in project') ) {
            $text .= ' - enable this API in your Google Cloud project (APIs & Services → Library).';
        }

        return "{$what}: {$text}";
    }
}
