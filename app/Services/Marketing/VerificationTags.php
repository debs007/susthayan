<?php

namespace App\Services\Marketing;

use App\Models\MarketingConnection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Site-ownership codes for Google Search Console and Meta, printed as
 * <meta> tags in the website's <head>. Cached so the storefront doesn't
 * query for them on every page.
 */
class VerificationTags
{
    private const string CACHE_KEY = 'marketing.verification_tags';

    /** @return array<string, string> meta name => content */
    public static function all(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                $tags = [];
                if ($code = MarketingConnection::peek(MarketingConnection::GOOGLE)?->setting('site_verification')) {
                    $tags['google-site-verification'] = $code;
                }
                if ($code = MarketingConnection::peek(MarketingConnection::META)?->setting('domain_verification')) {
                    $tags['facebook-domain-verification'] = $code;
                }

                return $tags;
            });
        } catch (Throwable) {
            // Before the migration runs, or with the cache down - never break the shop.
            return [];
        }
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** Accepts the bare code or the whole <meta ...> tag that Google/Meta show. */
    public static function extract(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $input, $m)) {
            $input = $m[1];
        }

        return preg_match('/^[A-Za-z0-9_\-]{6,200}$/', $input) ? $input : null;
    }
}
