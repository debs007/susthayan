<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Arr;

/**
 * One row per ad/analytics platform (google, meta). App keys and OAuth
 * tokens are encrypted with APP_KEY; account choices live in settings.
 */
class MarketingConnection extends Model
{
    public const string GOOGLE = 'google';

    public const string META = 'meta';

    public const array PROVIDERS = [self::GOOGLE, self::META];

    protected $fillable = [
        'provider', 'credentials', 'tokens', 'settings', 'account_name',
        'token_expires_at', 'connected_at', 'connected_by', 'last_error',
    ];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'tokens' => 'encrypted:array',
        'settings' => 'array',
        'token_expires_at' => 'datetime',
        'connected_at' => 'datetime',
    ];

    protected $hidden = ['credentials', 'tokens'];

    /** The row for a provider, created empty on first use. */
    public static function for(string $provider): self
    {
        abort_unless(in_array($provider, self::PROVIDERS, true), 404);

        return static::firstOrCreate(['provider' => $provider], ['settings' => []]);
    }

    /** Read-only lookup for places that shouldn't create rows (e.g. the storefront layout). */
    public static function peek(string $provider): ?self
    {
        return static::where('provider', $provider)->first();
    }

    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    public function credential(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->credentials ?? [], $key, $default);
    }

    public function token(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->tokens ?? [], $key, $default);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->settings ?? [], $key, $default);
    }

    public function mergeSettings(array $values): self
    {
        $this->settings = array_merge($this->settings ?? [], $values);

        return $this;
    }

    /** Step 1 done: the app keys needed to start the sign-in are saved. */
    public function hasKeys(): bool
    {
        return filled($this->credential('client_id')) && filled($this->credential('client_secret'));
    }

    /** Step 2 done: signed in and holding a usable token. */
    public function isConnected(): bool
    {
        return $this->connected_at !== null
            && filled($this->provider === self::GOOGLE ? $this->token('refresh_token') : $this->token('access_token'));
    }

    /** Meta user tokens last ~60 days and can't be refreshed silently. */
    public function tokenExpiringSoon(): bool
    {
        return $this->token_expires_at !== null && $this->token_expires_at->lt(now()->addDays(7));
    }

    public function disconnect(): void
    {
        $this->forceFill([
            'tokens' => null,
            'account_name' => null,
            'token_expires_at' => null,
            'connected_at' => null,
            'connected_by' => null,
            'last_error' => null,
        ])->save();
    }
}
