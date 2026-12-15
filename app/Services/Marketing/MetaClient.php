<?php

namespace App\Services\Marketing;

use App\Models\MarketingConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Facebook & Instagram ads through Meta's Graph / Marketing API. Signing
 * in with a Facebook account that manages the ad account and Page is all
 * that's needed - "Standard access" covers your own ad account.
 */
class MetaClient
{
    /** Graph / Marketing API version; override per install in the connection's settings. */
    public const string DEFAULT_VERSION = 'v27.0';

    public const array SCOPES = [
        'ads_management',
        'ads_read',
        'business_management',
        'pages_show_list',
        'pages_read_engagement',
        'pages_manage_ads',
    ];

    public function __construct(private readonly MarketingConnection $connection) {}

    public static function make(): self
    {
        return new self(MarketingConnection::for(MarketingConnection::META));
    }

    public function connection(): MarketingConnection
    {
        return $this->connection;
    }

    public function version(): string
    {
        return (string) ($this->connection->setting('api_version') ?: self::DEFAULT_VERSION);
    }

    private function url(string $path): string
    {
        return 'https://graph.facebook.com/'.$this->version().'/'.ltrim($path, '/');
    }

    // ------------------------------------------------------------------
    // Sign-in
    // ------------------------------------------------------------------

    public function authUrl(string $redirectUri, string $state): string
    {
        $params = [
            'client_id' => $this->connection->credential('client_id'),
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'response_type' => 'code',
        ];

        // A "Facebook Login for Business" configuration, if the app uses one;
        // otherwise ask for the permissions directly.
        if ($configId = $this->connection->credential('config_id')) {
            $params['config_id'] = $configId;
            $params['override_default_response_type'] = 'true';
        } else {
            $params['scope'] = implode(',', self::SCOPES);
        }

        return 'https://www.facebook.com/'.$this->version().'/dialog/oauth?'.http_build_query($params);
    }

    public function connect(string $code, string $redirectUri, ?int $userId): void
    {
        $short = $this->decode(Http::timeout(20)->get($this->url('oauth/access_token'), [
            'client_id' => $this->connection->credential('client_id'),
            'client_secret' => $this->connection->credential('client_secret'),
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]));

        // Swap for a long-lived (~60 day) token.
        $long = $this->decode(Http::timeout(20)->get($this->url('oauth/access_token'), [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $this->connection->credential('client_id'),
            'client_secret' => $this->connection->credential('client_secret'),
            'fb_exchange_token' => $short['access_token'],
        ]));

        $token = $long['access_token'] ?? $short['access_token'];
        $expiresIn = (int) ($long['expires_in'] ?? 60 * 24 * 3600);

        $this->connection->forceFill([
            'tokens' => ['access_token' => $token],
            'token_expires_at' => now()->addSeconds($expiresIn),
            'connected_at' => now(),
            'connected_by' => $userId,
            'last_error' => null,
        ])->save();

        $me = rescue(fn () => $this->get('me', ['fields' => 'id,name']), [], false);
        $this->connection->forceFill(['account_name' => $me['name'] ?? null])->save();
    }

    private function token(): string
    {
        if (! $this->connection->isConnected()) {
            throw new MarketingApiException('Facebook isn\'t connected yet - open Marketing → Connections.');
        }
        if ($this->connection->token_expires_at?->isPast()) {
            throw new MarketingApiException('The Facebook sign-in has expired. Open Marketing → Connections and click "Reconnect".');
        }

        return (string) $this->connection->token('access_token');
    }

    // ------------------------------------------------------------------
    // Accounts
    // ------------------------------------------------------------------

    /** @return array<int, array{id: string, name: string, currency: string, active: bool}> */
    public function adAccounts(): array
    {
        return collect($this->get('me/adaccounts', ['fields' => 'id,account_id,name,currency,account_status', 'limit' => 200])['data'] ?? [])
            ->map(fn ($a) => [
                'id' => $a['id'], // act_123...
                'name' => $a['name'] ?? $a['id'],
                'currency' => $a['currency'] ?? '',
                // 1 = active; anything else (disabled, unsettled, closed...) can't run ads.
                'active' => (int) ($a['account_status'] ?? 0) === 1,
            ])->sortBy('name')->values()->all();
    }

    /** @return array<int, array{id: string, name: string}> */
    public function pages(): array
    {
        return collect($this->get('me/accounts', ['fields' => 'id,name', 'limit' => 200])['data'] ?? [])
            ->map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']])
            ->sortBy('name')->values()->all();
    }

    /** @return array<int, string> granted permission names */
    public function grantedPermissions(): array
    {
        return collect($this->get('me/permissions')['data'] ?? [])
            ->where('status', 'granted')->pluck('permission')->values()->all();
    }

    /**
     * Meta's location key for a pincode or city in India.
     *
     * @return array{key: string, name: string, type: string}|null
     */
    public function findLocation(string $query, string $type, string $countryCode = 'IN'): ?array
    {
        $data = $this->get('search', [
            'type' => 'adgeolocation',
            'location_types' => json_encode([$type]),
            'q' => $query,
            'country_code' => $countryCode,
            'limit' => 5,
        ])['data'] ?? [];

        foreach ($data as $row) {
            if (($row['country_code'] ?? $countryCode) === $countryCode && ($row['type'] ?? $type) === $type) {
                return [
                    'key' => (string) $row['key'],
                    'name' => trim(($row['name'] ?? $query).(isset($row['region']) ? ', '.$row['region'] : '')),
                    'type' => $type,
                ];
            }
        }

        return null;
    }

    public function uploadImage(string $adAccountId, string $absolutePath): string
    {
        $data = $this->post($adAccountId.'/adimages', ['bytes' => base64_encode((string) file_get_contents($absolutePath))]);
        $image = collect($data['images'] ?? [])->first();

        if (empty($image['hash'])) {
            throw new MarketingApiException('Facebook: the image upload didn\'t return an image.');
        }

        return $image['hash'];
    }

    // ------------------------------------------------------------------
    // HTTP
    // ------------------------------------------------------------------

    public function get(string $path, array $params = []): array
    {
        return $this->decode(Http::timeout(30)->get($this->url($path), $this->auth($params)));
    }

    /** Arrays in $params are sent JSON-encoded, as the Graph API expects. */
    public function post(string $path, array $params = []): array
    {
        $params = array_map(fn ($v) => is_array($v) ? json_encode($v) : (is_bool($v) ? ($v ? 'true' : 'false') : $v), $params);

        return $this->decode(Http::asForm()->timeout(60)->post($this->url($path), $this->auth($params)));
    }

    public function delete(string $path): array
    {
        return $this->decode(Http::timeout(30)->delete($this->url($path).'?'.http_build_query($this->auth([]))));
    }

    private function auth(array $params): array
    {
        $token = $this->token();
        $params['access_token'] = $token;
        // Proves the call comes from our server (Meta recommends it for server calls).
        if ($secret = $this->connection->credential('client_secret')) {
            $params['appsecret_proof'] = hash_hmac('sha256', $token, $secret);
        }

        return $params;
    }

    private function decode(Response $response): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        throw new MarketingApiException(self::errorMessage($response->json() ?? [], $response->status()), $response->json());
    }

    public static function errorMessage(array $body, int $status): string
    {
        $e = $body['error'] ?? [];
        $text = trim(($e['error_user_title'] ?? '').' '.($e['error_user_msg'] ?? '')) ?: ($e['message'] ?? "request failed with HTTP {$status}");

        // Session / token problems -> tell them exactly what to do.
        if (($e['code'] ?? null) === 190) {
            $text = 'the Facebook sign-in is no longer valid (it expired or was revoked). Open Marketing → Connections and click "Reconnect".';
        } elseif (in_array($e['code'] ?? null, [10, 200, 294], true)) {
            $text .= ' - make sure the Facebook account you connected is an admin/advertiser on this ad account and Page, and that all permissions were allowed.';
        }

        return 'Facebook: '.$text;
    }
}
