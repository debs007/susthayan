<?php

namespace App\Services\Marketing;

use App\Models\Category;
use App\Models\MarketingConnection;
use App\Services\Reporting\SalesAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ready-made starting points for the campaign form, from our own data:
 * which categories can be advertised, the best-selling over-the-counter
 * products in each (keywords), and the areas that order the most.
 * Prescription medicines are never suggested - they can't be advertised.
 */
class CampaignSuggestions
{
    /** Categories with at least one active OTC product, with keyword ideas. */
    public function categories(): Collection
    {
        $since = CarbonImmutable::today()->subDays(90);

        $sales = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('o.status', SalesAnalyticsService::SOLD_STATUSES)
            ->where('o.created_at', '>=', $since)
            ->selectRaw('oi.product_id, SUM(oi.quantity) as units')
            ->groupBy('oi.product_id')
            ->pluck('units', 'product_id');

        $products = DB::table('products')
            ->where('is_active', true)
            ->where('prescription_required', false)
            ->whereNotNull('category_id')
            ->get(['id', 'name', 'category_id']);

        $searches = $this->searchQueries();

        return Category::query()
            ->where('is_active', true)
            ->whereIn('id', $products->pluck('category_id')->unique())
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id'])
            ->map(function (Category $category) use ($products, $sales, $searches) {
                $own = $products->where('category_id', $category->id)
                    ->sortByDesc(fn ($p) => (int) ($sales[$p->id] ?? 0))
                    ->values();

                $words = collect(preg_split('/[\s,&\/]+/', Str::lower($category->name)))->filter(fn ($w) => strlen($w) >= 4);
                $fromSearch = $searches->filter(fn ($q) => $words->contains(fn ($w) => str_contains($q, $w)))->take(8);

                $keywords = collect([Str::lower($category->name), Str::lower($category->name).' online', Str::lower($category->name).' near me'])
                    ->concat($own->take(10)->map(fn ($p) => Str::lower($this->clean($p->name))))
                    ->concat($fromSearch)
                    ->map(fn ($k) => trim($k))
                    ->filter(fn ($k) => $k !== '' && mb_strlen($k) <= 80 && str_word_count($k) <= 10)
                    ->unique()->take(20)->values();

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'otcCount' => $own->count(),
                    'topProducts' => $own->take(5)->pluck('name')->values(),
                    'keywords' => $keywords,
                    'headlines' => $this->headlines($category->name),
                    'descriptions' => $this->descriptions($category->name),
                    'landing' => route('storefront.products.index', ['category_id' => $category->id, 'otc' => 1]),
                ];
            })->values();
    }

    /** Areas that ordered most in the last 90 days, for one-click picking. */
    public function areas(int $limit = 24): Collection
    {
        return DB::table('orders as o')
            ->join('addresses as a', 'a.id', '=', 'o.address_id')
            ->whereIn('o.status', SalesAnalyticsService::SOLD_STATUSES)
            ->where('o.created_at', '>=', CarbonImmutable::today()->subDays(90))
            ->whereNotNull('a.pincode')
            ->selectRaw('a.pincode, MAX(a.city) as city, COUNT(*) as orders')
            ->groupBy('a.pincode')
            ->orderByDesc('orders')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => ['pincode' => (string) $r->pincode, 'city' => (string) $r->city, 'orders' => (int) $r->orders]);
    }

    /** The city we've seen for a pincode on customer addresses (helps when a platform doesn't know the pincode). */
    public function cityFor(string $pincode): ?string
    {
        return DB::table('addresses')->where('pincode', $pincode)->whereNotNull('city')
            ->selectRaw('city, COUNT(*) as n')->groupBy('city')->orderByDesc('n')->value('city');
    }

    /** Names of active prescription products - never allowed in ad text or keywords. */
    public function prescriptionNames(): Collection
    {
        return DB::table('products')->where('prescription_required', true)->where('is_active', true)
            ->pluck('name')->map(fn ($n) => Str::lower(trim($n)))->filter(fn ($n) => mb_strlen($n) >= 4)->unique()->values();
    }

    /** Google headlines are max 30 characters. */
    private function headlines(string $category): array
    {
        $brand = config('app.name', 'Susthayan');
        $c = Str::title($category);

        return collect([
            "{$c} at {$brand}",
            "Order {$c} Online",
            "Shop {$c} Near You",
            'Fast Home Delivery',
            'Genuine Products, Fair Prices',
            "{$brand} Pharmacy",
            'Order in a Few Taps',
        ])->map(fn ($h) => mb_strlen($h) > 30 ? mb_substr($h, 0, 30) : $h)->unique()->values()->all();
    }

    /** Google descriptions are max 90 characters. */
    private function descriptions(string $category): array
    {
        $brand = config('app.name', 'Susthayan');

        return collect([
            'Shop '.Str::lower($category)." from {$brand}. Genuine products delivered to your door.",
            'Browse, order online and get it delivered fast from a store near you.',
        ])->map(fn ($d) => mb_strlen($d) > 90 ? rtrim(mb_substr($d, 0, 89)).'.' : $d)->all();
    }

    /** "Vitamin D3 60K Capsule 4's" -> "vitamin d3 60k capsule" */
    private function clean(string $name): string
    {
        return trim(preg_replace(['/\b\d+\s*\'?s\b/i', '/[^\p{L}\p{N}\s\-]/u', '/\s+/'], ['', ' ', ' '], $name));
    }

    /** Recent Search Console queries (lower-cased), if Google is connected. */
    private function searchQueries(): Collection
    {
        try {
            $google = MarketingConnection::peek(MarketingConnection::GOOGLE);
            $site = $google?->setting('search_console_site');
            if (! $google?->isConnected() || ! $site) {
                return collect();
            }

            return collect(Cache::remember('marketing.keyword_queries.'.md5($site), 6 * 3600, function () use ($google, $site) {
                $rows = (new GoogleClient($google))->searchAnalytics($site, CarbonImmutable::today()->subDays(90), CarbonImmutable::today(), ['query'], 500);

                return collect($rows)->pluck('keys.0')->map(fn ($q) => Str::lower((string) $q))->all();
            }));
        } catch (Throwable) {
            return collect();
        }
    }
}
