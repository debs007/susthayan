<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers which ad (utm_* tags on the landing link) brought a visitor
 * to the website, for 30 days, so the order they place can be credited
 * to that campaign. Last click wins. Only the campaign tags are stored -
 * nothing about the visitor.
 */
class CaptureAdAttribution
{
    public const string COOKIE = 'sh_ad';

    public const int DAYS = 30;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->filled('utm_campaign')) {
            $clean = fn ($v, $max) => mb_substr(preg_replace('/[^A-Za-z0-9_\-.]/', '', (string) $v), 0, $max) ?: null;

            Cookie::queue(self::COOKIE, json_encode(array_filter([
                'source' => $clean($request->query('utm_source'), 60),
                'medium' => $clean($request->query('utm_medium'), 60),
                'campaign' => $clean($request->query('utm_campaign'), 120),
            ])), self::DAYS * 24 * 60);
        }

        return $next($request);
    }

    /** The remembered tags, ready to put on an order. */
    public static function forOrder(Request $request): array
    {
        $data = json_decode((string) $request->cookie(self::COOKIE), true);
        if (! is_array($data) || empty($data['campaign'])) {
            return [];
        }

        return [
            'utm_source' => $data['source'] ?? null,
            'utm_medium' => $data['medium'] ?? null,
            'utm_campaign' => $data['campaign'],
        ];
    }
}
