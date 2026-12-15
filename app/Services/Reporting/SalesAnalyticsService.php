<?php

namespace App\Services\Reporting;

use App\Models\Franchise;
use App\Services\Inventory\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Marketing analytics across the whole network - head office and every
 * franchise - for product (medicine) orders.
 *
 * "Sold" means a paid order that wasn't cancelled or refunded, counted on
 * the day it was placed: confirmed through delivered/picked up, which
 * includes POS walk-in sales. That's the demand signal marketing wants,
 * rather than waiting for delivery like the revenue figures do.
 *
 * A customer is a registered account, or - for walk-in POS sales with no
 * account - the phone number given at the counter.
 */
class SalesAnalyticsService
{
    public const array SOLD_STATUSES = ['confirmed', 'preparing', 'ready_for_dispatch', 'out_for_delivery', 'delivered', 'picked_up'];

    /** Custom ranges longer than this are charted per month instead of per day. */
    private const int MAX_DAILY_DAYS = 62;

    /** Per-request cache: customers and segments share the same per-customer rollups. */
    private array $memo = [];

    // ------------------------------------------------------------------
    // Base queries
    // ------------------------------------------------------------------

    /** Sold product orders in the window, with the store/channel filters applied. */
    private function orders(AnalyticsFilters $f): Builder
    {
        return DB::table('orders as o')
            ->where('o.order_type', 'product')
            ->whereIn('o.status', self::SOLD_STATUSES)
            ->whereBetween('o.created_at', [$f->from, $f->to])
            ->when($f->franchiseId, fn ($q) => $q->where('o.franchise_id', $f->franchiseId))
            ->when($f->channel, fn ($q) => $q->where('o.fulfillment_type', $f->channel));
    }

    /** Line items of those orders, joined to the product and its top-level category. */
    private function items(AnalyticsFilters $f): Builder
    {
        return $this->orders($f)
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as pc', 'pc.id', '=', 'c.parent_id');
    }

    /** Sub-categories roll up into their parent, so segments stay broad enough to market to. */
    private const string CATEGORY_ID = 'COALESCE(pc.id, c.id, 0)';

    private const string CATEGORY_NAME = "COALESCE(pc.name, c.name, 'Uncategorised')";

    /** Delivery pincode; for pickup/walk-in orders with no address, the store's own pincode. */
    private const string AREA_PINCODE = "COALESCE(a.pincode, fr.pincode, 'Unknown')";

    private const string AREA_CITY = "COALESCE(a.city, fr.city, '')";

    /** A customer's key: "u:<user id>", or "p:<phone>" for a walk-in with no account. */
    private const string IDENTITY = "CASE WHEN o.user_id IS NOT NULL THEN CONCAT('u:', o.user_id) ELSE CONCAT('p:', COALESCE(o.walk_in_customer_phone, '')) END";

    private function withArea(Builder $query): Builder
    {
        return $query
            ->leftJoin('addresses as a', 'a.id', '=', 'o.address_id')
            ->leftJoin('franchises as fr', 'fr.id', '=', 'o.franchise_id');
    }

    private function change(float $now, float $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }

    // ------------------------------------------------------------------
    // Overview
    // ------------------------------------------------------------------

    public function overview(AnalyticsFilters $f): array
    {
        $now = $this->totals($f);
        $before = $this->totals($f->previous());

        $customerMix = $this->newVsReturning($f);

        $channels = $this->orders($f)
            ->selectRaw('o.fulfillment_type as channel, COUNT(*) as orders, SUM(o.total_amount) as revenue')
            ->groupBy('o.fulfillment_type')
            ->get()
            ->map(fn ($r) => [
                'key' => (string) $r->channel,
                'label' => AnalyticsFilters::CHANNELS[$r->channel] ?? ucfirst((string) $r->channel),
                'orders' => (int) $r->orders,
                'value' => round((float) $r->revenue, 2),
            ])
            ->sortByDesc('value')
            ->values();

        $stores = $this->orders($f)
            ->leftJoin('franchises as fr', 'fr.id', '=', 'o.franchise_id')
            ->selectRaw("COALESCE(fr.name, 'Unassigned') as name, fr.type as type, COUNT(*) as orders, SUM(o.total_amount) as revenue")
            ->groupBy('fr.name', 'fr.type')
            ->orderByDesc('revenue')
            ->limit(12)
            ->get()
            ->map(fn ($r) => [
                'label' => $r->name,
                'type' => $r->type,
                'orders' => (int) $r->orders,
                'value' => round((float) $r->revenue, 2),
            ]);

        return [
            'revenue' => $now['revenue'],
            'orders' => $now['orders'],
            'units' => $now['units'],
            'customers' => $now['customers'],
            'aov' => $now['orders'] > 0 ? round($now['revenue'] / $now['orders'], 2) : 0.0,
            'revenueChange' => $this->change($now['revenue'], $before['revenue']),
            'ordersChange' => $this->change($now['orders'], $before['orders']),
            'unitsChange' => $this->change($now['units'], $before['units']),
            'customersChange' => $this->change($now['customers'], $before['customers']),
            'newCustomers' => $customerMix['new'],
            'returningCustomers' => $customerMix['returning'],
            'trend' => $this->trend($this->orders($f), $f),
            'channels' => $channels,
            'stores' => $stores,
        ];
    }

    /** @return array{revenue: float, orders: int, units: int, customers: int} */
    private function totals(AnalyticsFilters $f): array
    {
        $orders = $this->orders($f)
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(o.total_amount), 0) as revenue,
                COUNT(DISTINCT o.user_id) as registered,
                COUNT(DISTINCT CASE WHEN o.user_id IS NULL THEN o.walk_in_customer_phone END) as walk_ins')
            ->first();

        $units = (int) $this->orders($f)
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->sum('oi.quantity');

        return [
            'revenue' => round((float) $orders->revenue, 2),
            'orders' => (int) $orders->orders,
            'units' => $units,
            'customers' => (int) $orders->registered + (int) $orders->walk_ins,
        ];
    }

    /**
     * New = their first-ever order with us (anywhere in the network) falls
     * in this window; returning = they'd ordered before it.
     *
     * @return array{new: int, returning: int}
     */
    private function newVsReturning(AnalyticsFilters $f): array
    {
        $firstOrders = DB::table('orders')
            ->where('order_type', 'product')
            ->whereIn('status', self::SOLD_STATUSES)
            ->whereNotNull('user_id')
            ->selectRaw('user_id, MIN(created_at) as first_at')
            ->groupBy('user_id');

        $inWindow = $this->orders($f)->whereNotNull('o.user_id')->distinct()->select('o.user_id');

        $row = DB::query()
            ->fromSub($inWindow, 'w')
            ->joinSub($firstOrders, 'fo', 'fo.user_id', '=', 'w.user_id')
            ->selectRaw('SUM(CASE WHEN fo.first_at >= ? THEN 1 ELSE 0 END) as new_customers, COUNT(*) as total', [$f->from])
            ->first();

        $new = (int) ($row->new_customers ?? 0);

        return ['new' => $new, 'returning' => max(0, (int) ($row->total ?? 0) - $new)];
    }

    /**
     * Per-day (or per-month for long ranges) revenue and order count, in
     * the shape <x-portal.revenue-chart> draws.
     *
     * @param  Builder  $orders  an orders() query, optionally narrowed further
     */
    private function trend(Builder $orders, AnalyticsFilters $f, string $valueExpr = 'o.total_amount', string $countExpr = 'DISTINCT o.id'): array
    {
        $daily = (clone $orders)
            ->selectRaw("DATE(o.created_at) as day, SUM({$valueExpr}) as value, COUNT({$countExpr}) as orders")
            ->groupBy(DB::raw('DATE(o.created_at)'))
            ->get()
            ->mapWithKeys(fn ($r) => [substr((string) $r->day, 0, 10) => ['value' => (float) $r->value, 'orders' => (int) $r->orders]]);

        $monthly = $f->days() > self::MAX_DAILY_DAYS;
        $today = CarbonImmutable::today();
        $buckets = [];

        if ($monthly) {
            for ($m = $f->from->startOfMonth(); $m->lte($f->to); $m = $m->addMonthNoOverflow()) {
                $value = 0.0;
                $count = 0;
                foreach ($daily as $day => $row) {
                    if (str_starts_with($day, $m->format('Y-m'))) {
                        $value += $row['value'];
                        $count += $row['orders'];
                    }
                }
                $buckets[] = [
                    'key' => $m->format('Y-m'),
                    'label' => $m->format('M'),
                    'full' => $m->format('F Y'),
                    'value' => round($value, 2),
                    'orders' => $count,
                    'partial' => $m->lt($f->from) || $m->endOfMonth()->gt($f->to),
                ];
            }
        } else {
            for ($d = $f->from; $d->lte($f->to); $d = $d->addDay()) {
                $row = $daily[$d->toDateString()] ?? ['value' => 0.0, 'orders' => 0];
                $buckets[] = [
                    'key' => $d->toDateString(),
                    'label' => $d->format('j'),
                    'full' => $d->format('D, d M Y'),
                    'value' => round($row['value'], 2),
                    'orders' => $row['orders'],
                    'partial' => $d->isSameDay($today),
                ];
            }
        }

        return [
            'granularity' => $monthly ? 'month' : 'day',
            'from' => $f->from,
            'to' => $f->to,
            'buckets' => $buckets,
        ];
    }

    // ------------------------------------------------------------------
    // Medicines
    // ------------------------------------------------------------------

    /** Best sellers by units (or revenue), with reach and growth vs the previous period. */
    public function topMedicines(AnalyticsFilters $f, int $limit = 50, string $rankBy = 'units'): Collection
    {
        $rankBy = $rankBy === 'revenue' ? 'revenue' : 'units';

        $rows = $this->items($f)
            ->selectRaw('p.id, p.name, p.prescription_required, '.self::CATEGORY_NAME.' as category,
                SUM(oi.quantity) as units, SUM(oi.total_price) as revenue,
                COUNT(DISTINCT o.id) as orders,
                COUNT(DISTINCT o.user_id) + COUNT(DISTINCT CASE WHEN o.user_id IS NULL THEN o.walk_in_customer_phone END) as customers')
            ->groupBy('p.id', 'p.name', 'p.prescription_required', DB::raw(self::CATEGORY_NAME))
            ->orderByDesc($rankBy)
            ->orderByDesc($rankBy === 'units' ? 'revenue' : 'units')
            ->limit($limit)
            ->get();

        $previous = $this->items($f->previous())
            ->whereIn('p.id', $rows->pluck('id'))
            ->selectRaw('p.id, SUM(oi.quantity) as units')
            ->groupBy('p.id')
            ->pluck('units', 'id');

        return $rows->values()->map(fn ($r, $i) => [
            'rank' => $i + 1,
            'id' => (int) $r->id,
            'name' => $r->name,
            'category' => $r->category,
            'rx' => (bool) $r->prescription_required,
            'units' => (int) $r->units,
            'revenue' => round((float) $r->revenue, 2),
            'orders' => (int) $r->orders,
            'customers' => (int) $r->customers,
            'previousUnits' => (int) ($previous[$r->id] ?? 0),
            'growth' => $this->change((float) $r->units, (float) ($previous[$r->id] ?? 0)),
        ]);
    }

    /** Units and revenue by (top-level) category. */
    public function categories(AnalyticsFilters $f): Collection
    {
        return $this->items($f)
            ->selectRaw(self::CATEGORY_ID.' as id, '.self::CATEGORY_NAME.' as name,
                SUM(oi.quantity) as units, SUM(oi.total_price) as revenue, COUNT(DISTINCT o.id) as orders')
            ->groupBy(DB::raw(self::CATEGORY_ID), DB::raw(self::CATEGORY_NAME))
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'label' => $r->name,
                'units' => (int) $r->units,
                'value' => round((float) $r->revenue, 2),
                'orders' => (int) $r->orders,
            ]);
    }

    public function medicineDetail(AnalyticsFilters $f, int $productId): array
    {
        $product = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as pc', 'pc.id', '=', 'c.parent_id')
            ->where('p.id', $productId)
            ->selectRaw('p.id, p.name, p.unit, p.salt_composition, p.prescription_required, '.self::CATEGORY_NAME.' as category')
            ->first();

        abort_unless($product, 404);

        $scoped = fn (AnalyticsFilters $filters) => $this->items($filters)->where('oi.product_id', $productId);

        $totals = $scoped($f)->selectRaw('COALESCE(SUM(oi.quantity), 0) as units, COALESCE(SUM(oi.total_price), 0) as revenue, COUNT(DISTINCT o.id) as orders')->first();
        $previousUnits = (int) $scoped($f->previous())->sum('oi.quantity');

        $areas = $this->withArea($scoped($f))
            ->selectRaw(self::AREA_PINCODE.' as pincode, MAX('.self::AREA_CITY.') as city, SUM(oi.quantity) as units, SUM(oi.total_price) as revenue')
            ->groupBy(DB::raw(self::AREA_PINCODE))
            ->orderByDesc('units')
            ->limit(8)
            ->get();

        $stores = $scoped($f)
            ->leftJoin('franchises as fr', 'fr.id', '=', 'o.franchise_id')
            ->selectRaw("COALESCE(fr.name, 'Unassigned') as name, SUM(oi.quantity) as units, SUM(oi.total_price) as revenue")
            ->groupBy('fr.name')
            ->orderByDesc('units')
            ->limit(8)
            ->get();

        $customers = $scoped($f)
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->selectRaw(self::IDENTITY." as identity, MAX(COALESCE(u.name, o.walk_in_customer_name, 'Walk-in customer')) as name, MAX(COALESCE(u.mobile, o.walk_in_customer_phone)) as mobile,
                SUM(oi.quantity) as units, COUNT(DISTINCT o.id) as orders")
            ->groupBy(DB::raw(self::IDENTITY))
            ->orderByDesc('units')
            ->limit(10)
            ->get();

        return [
            'product' => $product,
            'units' => (int) $totals->units,
            'revenue' => round((float) $totals->revenue, 2),
            'orders' => (int) $totals->orders,
            'growth' => $this->change((float) $totals->units, (float) $previousUnits),
            'trend' => $this->trend($scoped($f), $f, 'oi.total_price'),
            'areas' => $areas,
            'stores' => $stores,
            'customers' => $customers,
        ];
    }

    // ------------------------------------------------------------------
    // Areas
    // ------------------------------------------------------------------

    /** Where orders come from, by pincode. */
    public function areas(AnalyticsFilters $f, int $limit = 50): Collection
    {
        $rows = $this->withArea($this->orders($f))
            ->selectRaw(self::AREA_PINCODE.' as pincode, MAX('.self::AREA_CITY.') as city,
                COUNT(*) as orders, SUM(o.total_amount) as revenue,
                COUNT(DISTINCT o.user_id) + COUNT(DISTINCT CASE WHEN o.user_id IS NULL THEN o.walk_in_customer_phone END) as customers,
                SUM(CASE WHEN o.address_id IS NULL THEN 1 ELSE 0 END) as at_store')
            ->groupBy(DB::raw(self::AREA_PINCODE))
            ->orderByDesc('orders')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();

        $previous = $this->withArea($this->orders($f->previous()))
            ->selectRaw(self::AREA_PINCODE.' as pincode, COUNT(*) as orders')
            ->groupBy(DB::raw(self::AREA_PINCODE))
            ->pluck('orders', 'pincode');

        return $rows->values()->map(fn ($r, $i) => [
            'rank' => $i + 1,
            'pincode' => (string) $r->pincode,
            'city' => (string) $r->city,
            'orders' => (int) $r->orders,
            'value' => round((float) $r->revenue, 2),
            'customers' => (int) $r->customers,
            'atStore' => (int) $r->at_store,
            'aov' => (int) $r->orders > 0 ? round((float) $r->revenue / (int) $r->orders, 2) : 0.0,
            'growth' => $this->change((float) $r->orders, (float) ($previous[$r->pincode] ?? 0)),
        ]);
    }

    /** Same, rolled up by city. */
    public function cities(AnalyticsFilters $f): Collection
    {
        return $this->withArea($this->orders($f))
            ->selectRaw("COALESCE(NULLIF(".self::AREA_CITY.", ''), 'Unknown') as city, COUNT(*) as orders, SUM(o.total_amount) as revenue")
            ->groupBy(DB::raw("COALESCE(NULLIF(".self::AREA_CITY.", ''), 'Unknown')"))
            ->orderByDesc('orders')
            ->limit(15)
            ->get()
            ->map(fn ($r) => ['label' => $r->city, 'orders' => (int) $r->orders, 'value' => round((float) $r->revenue, 2)]);
    }

    public function areaDetail(AnalyticsFilters $f, string $pincode): array
    {
        $scopedOrders = fn (AnalyticsFilters $filters) => $this->withArea($this->orders($filters))
            ->whereRaw(self::AREA_PINCODE.' = ?', [$pincode]);

        $totals = $scopedOrders($f)->selectRaw('COUNT(*) as orders, COALESCE(SUM(o.total_amount), 0) as revenue, MAX('.self::AREA_CITY.') as city')->first();

        $medicines = $scopedOrders($f)
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->selectRaw('p.id, p.name, SUM(oi.quantity) as units, SUM(oi.total_price) as revenue')
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('units')
            ->limit(10)
            ->get();

        $categories = $scopedOrders($f)
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as pc', 'pc.id', '=', 'c.parent_id')
            ->selectRaw(self::CATEGORY_NAME.' as label, SUM(oi.total_price) as value')
            ->groupBy(DB::raw(self::CATEGORY_NAME))
            ->orderByDesc('value')
            ->limit(8)
            ->get();

        $customers = $scopedOrders($f)
            ->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->selectRaw(self::IDENTITY." as identity, MAX(COALESCE(u.name, o.walk_in_customer_name, 'Walk-in customer')) as name, MAX(COALESCE(u.mobile, o.walk_in_customer_phone)) as mobile,
                COUNT(*) as orders, SUM(o.total_amount) as revenue")
            ->groupBy(DB::raw(self::IDENTITY))
            ->orderByDesc('orders')
            ->limit(10)
            ->get();

        return [
            'pincode' => $pincode,
            'city' => $totals->city,
            'orders' => (int) $totals->orders,
            'revenue' => round((float) $totals->revenue, 2),
            'trend' => $this->trend($scopedOrders($f), $f),
            'medicines' => $medicines,
            'categories' => $categories,
            'customers' => $customers,
        ];
    }

    // ------------------------------------------------------------------
    // Customers
    // ------------------------------------------------------------------

    /**
     * Everyone who bought in the window, registered and walk-in, with
     * order count, spend, first/last order and favourite category.
     *
     * @return Collection<int, array<string, mixed>> keyed by identity ("u:12" / "p:98xxxxxx")
     */
    private function customerStats(AnalyticsFilters $f): Collection
    {
        return $this->memo[__FUNCTION__.json_encode($f->query())] ??= $this->loadCustomerStats($f);
    }

    private function loadCustomerStats(AnalyticsFilters $f): Collection
    {
        $registered = $this->orders($f)
            ->whereNotNull('o.user_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->selectRaw('o.user_id as id, MAX(u.name) as name, MAX(u.mobile) as mobile,
                COUNT(*) as orders, SUM(o.total_amount) as revenue, MIN(o.created_at) as first_at, MAX(o.created_at) as last_at')
            ->groupBy('o.user_id')
            ->get()
            ->map(fn ($r) => [
                'key' => 'u:'.$r->id,
                'type' => 'registered',
                'name' => $r->name,
                'mobile' => $r->mobile,
                'orders' => (int) $r->orders,
                'revenue' => round((float) $r->revenue, 2),
                'firstAt' => $r->first_at,
                'lastAt' => $r->last_at,
            ]);

        $walkIns = $this->orders($f)
            ->whereNull('o.user_id')
            ->whereNotNull('o.walk_in_customer_phone')
            ->where('o.walk_in_customer_phone', '!=', '')
            ->selectRaw('o.walk_in_customer_phone as phone, MAX(o.walk_in_customer_name) as name,
                COUNT(*) as orders, SUM(o.total_amount) as revenue, MIN(o.created_at) as first_at, MAX(o.created_at) as last_at')
            ->groupBy('o.walk_in_customer_phone')
            ->get()
            ->map(fn ($r) => [
                'key' => 'p:'.$r->phone,
                'type' => 'walk-in',
                'name' => $r->name ?: 'Walk-in customer',
                'mobile' => $r->phone,
                'orders' => (int) $r->orders,
                'revenue' => round((float) $r->revenue, 2),
                'firstAt' => $r->first_at,
                'lastAt' => $r->last_at,
            ]);

        return $registered->concat($walkIns)->keyBy('key');
    }

    /**
     * Spend and order count per customer per segment value - top-level
     * category, or whether the medicine needs a prescription.
     *
     * @return Collection<string, array<string, array{spend: float, orders: int}>> identity => [segment => stats]
     */
    private function customerSpendBy(AnalyticsFilters $f, string $dimension): Collection
    {
        return $this->memo[__FUNCTION__.$dimension.json_encode($f->query())] ??= $this->loadCustomerSpendBy($f, $dimension);
    }

    private function loadCustomerSpendBy(AnalyticsFilters $f, string $dimension): Collection
    {
        $segmentExpr = $dimension === 'rx'
            ? "CASE WHEN p.prescription_required = 1 THEN 'rx' ELSE 'otc' END"
            : self::CATEGORY_NAME;

        $identityExpr = self::IDENTITY;

        return $this->items($f)
            ->where(fn ($q) => $q->whereNotNull('o.user_id')->orWhere(fn ($w) => $w->whereNotNull('o.walk_in_customer_phone')->where('o.walk_in_customer_phone', '!=', '')))
            ->selectRaw("{$identityExpr} as identity, {$segmentExpr} as segment, SUM(oi.total_price) as spend, COUNT(DISTINCT o.id) as orders")
            ->groupBy(DB::raw($identityExpr), DB::raw($segmentExpr))
            ->get()
            ->groupBy('identity')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [(string) $r->segment => ['spend' => (float) $r->spend, 'orders' => (int) $r->orders]])->all());
    }

    /**
     * The category a customer keeps coming back for: the one in the most
     * of their orders, ties going to the one they spend more on. Counting
     * orders rather than rupees stops one expensive purchase outweighing
     * a monthly habit.
     */
    private function primaryOf(array $bySegment): ?string
    {
        if ($bySegment === []) {
            return null;
        }

        uasort($bySegment, fn ($a, $b) => [$b['orders'], $b['spend']] <=> [$a['orders'], $a['spend']]);

        return (string) array_key_first($bySegment);
    }

    public function customers(AnalyticsFilters $f, int $limit = 100): array
    {
        $stats = $this->customerStats($f);
        $favourites = $this->customerSpendBy($f, 'category')
            ->map(fn ($bySegment) => $this->primaryOf($bySegment));

        $total = $stats->count();
        $repeat = $stats->where('orders', '>=', 2)->count();

        $buckets = ['1 order' => 0, '2 orders' => 0, '3-5 orders' => 0, '6-10 orders' => 0, '11+ orders' => 0];
        foreach ($stats as $row) {
            $n = $row['orders'];
            $buckets[match (true) {
                $n <= 1 => '1 order',
                $n === 2 => '2 orders',
                $n <= 5 => '3-5 orders',
                $n <= 10 => '6-10 orders',
                default => '11+ orders',
            }]++;
        }

        $rows = $stats
            ->sortBy([['orders', 'desc'], ['revenue', 'desc']])
            ->take($limit)
            ->values()
            ->map(fn ($row, $i) => $row + [
                'rank' => $i + 1,
                'aov' => $row['orders'] > 0 ? round($row['revenue'] / $row['orders'], 2) : 0.0,
                'favourite' => $favourites[$row['key']] ?? null,
                'daysSinceLast' => $row['lastAt'] ? (int) CarbonImmutable::parse($row['lastAt'])->diffInDays(CarbonImmutable::now()) : null,
            ]);

        return [
            'rows' => $rows,
            'total' => $total,
            'repeat' => $repeat,
            'repeatRate' => $total > 0 ? round($repeat / $total * 100, 1) : 0.0,
            'avgOrders' => $total > 0 ? round($stats->sum('orders') / $total, 2) : 0.0,
            'avgSpend' => $total > 0 ? round($stats->sum('revenue') / $total, 2) : 0.0,
            'distribution' => collect($buckets)->map(fn ($count, $label) => ['label' => $label, 'value' => $count])->values(),
        ];
    }

    public function customerDetail(AnalyticsFilters $f, string $identity): array
    {
        [$type, $id] = array_pad(explode(':', $identity, 2), 2, '');
        abort_unless(in_array($type, ['u', 'p'], true) && $id !== '', 404);

        $narrow = fn (Builder $q) => $type === 'u'
            ? $q->where('o.user_id', (int) $id)
            : $q->whereNull('o.user_id')->where('o.walk_in_customer_phone', $id);

        $profile = $type === 'u'
            ? DB::table('users')->where('id', (int) $id)->select('id', 'name', 'mobile', 'created_at')->first()
            : (object) ['id' => null, 'name' => DB::table('orders')->whereNull('user_id')->where('walk_in_customer_phone', $id)->whereNotNull('walk_in_customer_name')->value('walk_in_customer_name') ?? 'Walk-in customer', 'mobile' => $id, 'created_at' => null];

        abort_unless($profile, 404);

        // Their full history (not just this window) - who they are as a customer.
        $allTime = new AnalyticsFilters(CarbonImmutable::create(2000), CarbonImmutable::now()->endOfDay());

        $lifetime = $narrow($this->orders($allTime))
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(o.total_amount), 0) as revenue, MIN(o.created_at) as first_at, MAX(o.created_at) as last_at')
            ->first();

        $categories = $narrow($this->items($f))
            ->selectRaw(self::CATEGORY_NAME.' as label, SUM(oi.total_price) as value, SUM(oi.quantity) as units')
            ->groupBy(DB::raw(self::CATEGORY_NAME))
            ->orderByDesc('value')
            ->get();

        $medicines = $narrow($this->items($allTime))
            ->selectRaw('p.id, p.name, SUM(oi.quantity) as units, COUNT(DISTINCT o.id) as orders, MAX(o.created_at) as last_at')
            ->groupBy('p.id', 'p.name')
            ->orderByDesc('orders')
            ->orderByDesc('units')
            ->limit(12)
            ->get();

        $orders = $narrow($this->orders($allTime))
            ->leftJoin('franchises as fr', 'fr.id', '=', 'o.franchise_id')
            ->select('o.id', 'o.created_at', 'o.total_amount', 'o.status', 'o.fulfillment_type', 'fr.name as store')
            ->orderByDesc('o.created_at')
            ->limit(15)
            ->get();

        return [
            'identity' => $identity,
            'profile' => $profile,
            'isWalkIn' => $type === 'p',
            'lifetimeOrders' => (int) $lifetime->orders,
            'lifetimeRevenue' => round((float) $lifetime->revenue, 2),
            'firstAt' => $lifetime->first_at,
            'lastAt' => $lifetime->last_at,
            'categories' => $categories,
            'medicines' => $medicines,
            'orders' => $orders,
        ];
    }

    // ------------------------------------------------------------------
    // Stock risk
    // ------------------------------------------------------------------

    /**
     * Medicines running out: what each store has left against how fast it
     * sold in the window. Days of cover = available / average daily units.
     * Super franchises are skipped - their shelves never run out.
     */
    public function stockRisk(AnalyticsFilters $f, StockService $stock): array
    {
        $stores = Franchise::query()
            ->where('type', '!=', Franchise::TYPE_SUPER)
            ->when($f->franchiseId, fn ($q) => $q->whereKey($f->franchiseId))
            ->pluck('name', 'id');

        if ($stores->isEmpty()) {
            return ['rows' => collect(), 'counts' => ['out' => 0, 'critical' => 0, 'low' => 0], 'skippedSuper' => (bool) $f->franchiseId];
        }

        $available = DB::table('inventory')
            ->whereIn('franchise_id', $stores->keys())
            ->selectRaw('franchise_id, product_id, SUM(quantity - reserved_quantity) as available')
            ->groupBy('franchise_id', 'product_id')
            ->get()
            ->keyBy(fn ($r) => $r->franchise_id.'-'.$r->product_id);

        $demand = $this->items($f)
            ->whereIn('o.franchise_id', $stores->keys())
            ->selectRaw('o.franchise_id, oi.product_id, SUM(oi.quantity) as units')
            ->groupBy('o.franchise_id', 'oi.product_id')
            ->get()
            ->keyBy(fn ($r) => $r->franchise_id.'-'.$r->product_id);

        $days = max($f->days(), 1);
        $rows = collect();

        foreach ($demand->keys()->merge($available->keys())->unique() as $key) {
            [$franchiseId, $productId] = array_map('intval', explode('-', $key));
            $avail = max(0, (int) ($available[$key]->available ?? 0));
            $units = (int) ($demand[$key]->units ?? 0);
            $daily = $units / $days;
            $cover = $daily > 0 ? $avail / $daily : null;

            $status = match (true) {
                $avail <= 0 && $units > 0 => 'out',
                $cover !== null && $cover < 7 => 'critical',
                $cover !== null && $cover < 14 => 'low',
                $avail <= 0 && isset($available[$key]) => 'depleted',
                default => null,
            };

            if ($status === null) {
                continue;
            }

            $rows->push([
                'franchiseId' => $franchiseId,
                'productId' => $productId,
                'store' => $stores[$franchiseId] ?? '—',
                'available' => $avail,
                'units' => $units,
                'daily' => round($daily, 2),
                'cover' => $cover !== null ? round($cover, 1) : null,
                'status' => $status,
                // Enough for 30 days at the current pace.
                'reorder' => $daily > 0 ? max(0, (int) ceil($daily * 30) - $avail) : 0,
            ]);
        }

        $names = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('categories as pc', 'pc.id', '=', 'c.parent_id')
            ->whereIn('p.id', $rows->pluck('productId')->unique())
            ->selectRaw('p.id, p.name, '.self::CATEGORY_NAME.' as category')
            ->get()
            ->keyBy('id');

        $order = ['out' => 0, 'critical' => 1, 'low' => 2, 'depleted' => 3];

        $rows = $rows
            ->map(fn ($r) => $r + ['name' => $names[$r['productId']]->name ?? '#'.$r['productId'], 'category' => $names[$r['productId']]->category ?? '—'])
            ->sortBy([fn ($a, $b) => $order[$a['status']] <=> $order[$b['status']], fn ($a, $b) => ($a['cover'] ?? 0) <=> ($b['cover'] ?? 0), fn ($a, $b) => $b['units'] <=> $a['units']])
            ->values();

        return [
            'rows' => $rows,
            'counts' => [
                'out' => $rows->where('status', 'out')->count(),
                'critical' => $rows->where('status', 'critical')->count(),
                'low' => $rows->where('status', 'low')->count(),
            ],
            'skippedSuper' => false,
        ];
    }

    // ------------------------------------------------------------------
    // Segments
    // ------------------------------------------------------------------

    public const array DIMENSIONS = ['category' => 'Medicine category', 'rx' => 'Prescription vs OTC'];

    private const array RX_SEGMENTS = [
        'rx-only' => 'Prescription only',
        'both' => 'Prescription + OTC',
        'otc-only' => 'OTC only',
    ];

    /**
     * Each customer goes into one segment: by the category they spend the
     * most on, or by whether they buy prescription medicines, OTC, or both.
     *
     * @return array{segments: Collection, members: Collection}
     */
    public function segments(AnalyticsFilters $f, string $dimension = 'category'): array
    {
        $dimension = array_key_exists($dimension, self::DIMENSIONS) ? $dimension : 'category';
        $stats = $this->customerStats($f);
        $spend = $this->customerSpendBy($f, $dimension);

        $members = collect();
        foreach ($spend as $identity => $bySegment) {
            if (! isset($stats[$identity])) {
                continue;
            }

            $total = array_sum(array_column($bySegment, 'spend'));
            if ($dimension === 'rx') {
                $hasRx = isset($bySegment['rx']);
                $hasOtc = isset($bySegment['otc']);
                $key = $hasRx && $hasOtc ? 'both' : ($hasRx ? 'rx-only' : 'otc-only');
                $label = self::RX_SEGMENTS[$key];
                $share = $total > 0 ? round(($bySegment['rx']['spend'] ?? 0) / $total * 100) : null;
            } else {
                $key = $this->primaryOf($bySegment);
                $label = $key;
                $share = $total > 0 ? round($bySegment[$key]['spend'] / $total * 100) : null;
            }

            $members->push($stats[$identity] + [
                'segment' => $key,
                'segmentLabel' => $label,
                // Category: share of their spend on it - 70%+ is a customer
                // loyal to that kind of medicine. Rx/OTC: share on Rx.
                'share' => $share,
                // Everything they buy from, for "also buys" targeting.
                'buysFrom' => array_keys($bySegment),
            ]);
        }

        $segments = $members
            ->groupBy('segment')
            ->map(function ($group, $key) use ($members, $dimension) {
                $customers = $group->count();

                return [
                    'key' => (string) $key,
                    'label' => $group->first()['segmentLabel'],
                    'customers' => $customers,
                    // Everyone who bought from this category at all, main
                    // category or not - the wider audience for a campaign.
                    'reach' => $dimension === 'category'
                        ? $members->filter(fn ($m) => in_array($key, $m['buysFrom'], true))->count()
                        : $customers,
                    'value' => round($group->sum('revenue'), 2),
                    'avgSpend' => $customers > 0 ? round($group->sum('revenue') / $customers, 2) : 0.0,
                    'avgOrders' => $customers > 0 ? round($group->sum('orders') / $customers, 2) : 0.0,
                    'repeat' => $group->where('orders', '>=', 2)->count(),
                    'loyal' => $dimension === 'category' ? $group->filter(fn ($m) => ($m['share'] ?? 0) >= 70)->count() : null,
                ];
            })
            ->sortByDesc('customers')
            ->values();

        return ['segments' => $segments, 'members' => $members, 'dimension' => $dimension];
    }

    /**
     * One segment up close: who's in it and what they buy - the brief for
     * a campaign aimed at it.
     */
    public function segmentDetail(AnalyticsFilters $f, string $dimension, string $segment, bool $wholeAudience = false): array
    {
        $result = $this->segments($f, $dimension);
        $summary = $result['segments']->firstWhere('key', $segment);

        // The segment itself, or (category view) everyone who bought from
        // that category at all, main category or not.
        $members = $result['members']
            ->filter(fn ($m) => $m['segment'] === $segment || ($wholeAudience && $result['dimension'] === 'category' && in_array($segment, $m['buysFrom'], true)))
            ->values();

        abort_unless($summary, 404);

        $userIds = $members->where('type', 'registered')->map(fn ($m) => (int) substr($m['key'], 2))->values()->all();
        $phones = $members->where('type', 'walk-in')->pluck('mobile')->values()->all();

        $bought = $this->items($f)->where(function ($q) use ($userIds, $phones) {
            $q->whereIn('o.user_id', $userIds ?: [0])
                ->orWhere(fn ($w) => $w->whereNull('o.user_id')->whereIn('o.walk_in_customer_phone', $phones ?: ['']));
        });

        $medicines = (clone $bought)
            ->selectRaw('p.id, p.name, p.prescription_required, SUM(oi.quantity) as units, SUM(oi.total_price) as revenue,
                COUNT(DISTINCT o.user_id) + COUNT(DISTINCT CASE WHEN o.user_id IS NULL THEN o.walk_in_customer_phone END) as buyers')
            ->groupBy('p.id', 'p.name', 'p.prescription_required')
            ->orderByDesc('buyers')
            ->orderByDesc('units')
            ->limit(10)
            ->get();

        $areas = $this->withArea(clone $bought)
            ->selectRaw(self::AREA_PINCODE.' as pincode, MAX('.self::AREA_CITY.') as city, COUNT(DISTINCT o.id) as orders')
            ->groupBy(DB::raw(self::AREA_PINCODE))
            ->orderByDesc('orders')
            ->limit(6)
            ->get();

        return [
            'summary' => $summary,
            'dimension' => $result['dimension'],
            'wholeAudience' => $wholeAudience && $result['dimension'] === 'category',
            'members' => $members->sortByDesc('revenue')->values(),
            'medicines' => $medicines,
            'areas' => $areas,
        ];
    }
}
