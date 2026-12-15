<?php

namespace App\Services\Marketing;

use App\Models\MarketingConnection;
use App\Services\Inventory\StockService;
use App\Services\Reporting\AnalyticsFilters;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The "Search & website" tab: what people search on Google to find the
 * shop (Search Console), how visitors arrive (Google Analytics), and the
 * opportunities in between - product pages people find but can't buy,
 * and searches where a small push up the results would pay off.
 *
 * Each source is fetched independently and cached for 6 hours, so one
 * being disconnected or failing never blanks the rest.
 */
class SeoInsights
{
    private const int CACHE_SECONDS = 6 * 3600;

    public function for(AnalyticsFilters $filters, bool $refresh = false): array
    {
        $google = MarketingConnection::for(MarketingConnection::GOOGLE);
        $from = $filters->from;
        // Search Console data lags ~2 days; asking for today just returns less.
        $to = $filters->to->min(CarbonImmutable::today());

        if (! $google->isConnected()) {
            return ['connected' => false];
        }

        $site = $google->setting('search_console_site');
        $property = $google->setting('analytics_property');
        $client = new GoogleClient($google);

        $search = $site ? $this->cached("search.{$site}", $from, $to, $refresh, function () use ($client, $site, $from, $to) {
            $totals = $client->searchAnalytics($site, $from, $to, [], 1)[0] ?? [];
            $previousFrom = $from->subDays((int) $from->diffInDays($to) + 1);
            $previous = $client->searchAnalytics($site, $previousFrom, $from->subDay(), [], 1)[0] ?? [];

            return [
                'totals' => [
                    'clicks' => (int) ($totals['clicks'] ?? 0),
                    'impressions' => (int) ($totals['impressions'] ?? 0),
                    'ctr' => round(($totals['ctr'] ?? 0) * 100, 1),
                    'position' => round($totals['position'] ?? 0, 1),
                    'previousClicks' => (int) ($previous['clicks'] ?? 0),
                ],
                'queries' => $this->rows($client->searchAnalytics($site, $from, $to, ['query'], 250)),
                'pages' => $this->rows($client->searchAnalytics($site, $from, $to, ['page'], 250)),
                'devices' => $this->rows($client->searchAnalytics($site, $from, $to, ['device'], 5)),
            ];
        }) : ['error' => 'Pick your website in Marketing → Connections (step 3) to see search data.'];

        $traffic = $property ? $this->cached("ga.{$property}", $from, $to, $refresh, function () use ($client, $property, $from, $to) {
            $totals = $client->analyticsReport($property, $from, $to, [], ['sessions', 'totalUsers', 'newUsers'], 1)[0] ?? [];

            return [
                'totals' => [
                    'sessions' => (int) ($totals['sessions'] ?? 0),
                    'users' => (int) ($totals['totalUsers'] ?? 0),
                    'newUsers' => (int) ($totals['newUsers'] ?? 0),
                ],
                'channels' => $client->analyticsReport($property, $from, $to, ['sessionDefaultChannelGroup'], ['sessions', 'totalUsers'], 12),
                'landing' => $client->analyticsReport($property, $from, $to, ['landingPage'], ['sessions'], 15),
                'sources' => $client->analyticsReport($property, $from, $to, ['sessionSource'], ['sessions'], 10),
            ];
        }) : null;

        if (isset($search['pages'])) {
            $search['pages'] = $this->nameProductPages($search['pages']);
        }
        $opportunities = isset($search['pages']) ? $this->opportunities($search) : [];

        return [
            'connected' => true,
            'site' => $site,
            'property' => $property ? ($google->setting('analytics_property_name') ?: $property) : null,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'traffic' => $traffic,
            'opportunities' => $opportunities,
            'fetchedAt' => $search['fetchedAt'] ?? $traffic['fetchedAt'] ?? null,
        ];
    }

    private function cached(string $key, CarbonImmutable $from, CarbonImmutable $to, bool $refresh, callable $fetch): array
    {
        $cacheKey = 'marketing.seo.'.md5($key.$from->toDateString().$to->toDateString());
        if ($refresh) {
            Cache::forget($cacheKey);
        }

        try {
            return Cache::remember($cacheKey, self::CACHE_SECONDS, fn () => $fetch() + ['fetchedAt' => now()->toIso8601String()]);
        } catch (Throwable $e) {
            return ['error' => $e instanceof MarketingApiException ? $e->getMessage() : 'Couldn\'t load: '.$e->getMessage()];
        }
    }

    /** "/products/12" reads better as the product's name. */
    private function nameProductPages(array $pages): array
    {
        $ids = collect($pages)->map(fn ($p) => preg_match('~/products/(\d+)(?:[/?#]|$)~', $p['key'], $m) ? (int) $m[1] : null)->filter()->unique()->all();
        $names = $ids ? DB::table('products')->whereIn('id', $ids)->pluck('name', 'id') : collect();

        return array_map(function ($p) use ($names) {
            $id = preg_match('~/products/(\d+)(?:[/?#]|$)~', $p['key'], $m) ? (int) $m[1] : null;

            return $p + ['label' => $id && isset($names[$id]) ? $names[$id] : null];
        }, $pages);
    }

    private function rows(array $rows): array
    {
        return array_map(fn ($r) => [
            'key' => (string) ($r['keys'][0] ?? ''),
            'clicks' => (int) ($r['clicks'] ?? 0),
            'impressions' => (int) ($r['impressions'] ?? 0),
            'ctr' => round(($r['ctr'] ?? 0) * 100, 1),
            'position' => round($r['position'] ?? 0, 1),
        ], $rows);
    }

    /**
     * 1. Product pages people find on Google that can't be bought right now
     *    (out of stock everywhere) - restock or lose those visits.
     * 2. Searches on page 2 (position 8-20) with real demand - better page
     *    titles/descriptions or content could lift them to page 1.
     * 3. Searches seen a lot but rarely clicked - the title/description in
     *    Google isn't convincing.
     */
    private function opportunities(array $search): array
    {
        $productPages = collect($search['pages'])
            ->map(fn ($p) => $p + ['productId' => preg_match('~/products/(\d+)(?:[/?#]|$)~', $p['key'], $m) ? (int) $m[1] : null])
            ->filter(fn ($p) => $p['productId']);

        $unavailable = collect();
        if ($productPages->isNotEmpty()) {
            $ids = $productPages->pluck('productId')->unique()->all();
            $products = DB::table('products')->whereIn('id', $ids)->get(['id', 'name', 'is_active', 'prescription_required'])->keyBy('id');

            // Sellable anywhere = a super franchise exists, or some store has free stock.
            $alwaysStocked = DB::table('franchises')->where('type', 'super')->where('status', 'active')->exists();
            $stock = DB::table('inventory')->whereIn('product_id', $ids)
                ->selectRaw('product_id, SUM(quantity - reserved_quantity) as available')
                ->groupBy('product_id')->pluck('available', 'product_id');

            $unavailable = $productPages
                ->filter(fn ($p) => isset($products[$p['productId']]) && (! $products[$p['productId']]->is_active || (! $alwaysStocked && (int) ($stock[$p['productId']] ?? 0) <= 0)))
                ->map(fn ($p) => $p + [
                    'name' => $products[$p['productId']]->name,
                    'reason' => ! $products[$p['productId']]->is_active ? 'Hidden from the shop' : 'Out of stock everywhere',
                ])
                ->sortByDesc('impressions')->take(10)->values();
        }

        $nearPageOne = collect($search['queries'])
            ->filter(fn ($q) => $q['position'] >= 8 && $q['position'] <= 20 && $q['impressions'] >= 20)
            ->sortByDesc('impressions')->take(10)->values();

        $lowClicks = collect($search['queries'])
            ->filter(fn ($q) => $q['impressions'] >= 50 && $q['position'] < 8 && $q['ctr'] < 2)
            ->sortByDesc('impressions')->take(10)->values();

        return [
            'unavailable' => $unavailable->all(),
            'nearPageOne' => $nearPageOne->all(),
            'lowClicks' => $lowClicks->all(),
        ];
    }
}
