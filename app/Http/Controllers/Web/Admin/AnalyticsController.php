<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Franchise;
use App\Services\Inventory\StockService;
use App\Services\Marketing\SeoInsights;
use App\Services\Reporting\AnalyticsFilters;
use App\Services\Reporting\SalesAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sales & marketing analytics for the whole network: best-selling
 * medicines, where orders come from, repeat customers, stock running out
 * and customer segments by the kind of medicine they buy.
 *
 * index()  - the page, every tab rendered once for the current filters.
 * sheet()  - a drill-down side sheet (medicine / area / customer / segment).
 * export() - any section as a spreadsheet (CSV, opens in Excel).
 */
class AnalyticsController extends Controller
{
    public const array TABS = [
        'overview' => 'Overview',
        'medicines' => 'Medicines',
        'areas' => 'Areas',
        'customers' => 'Customers',
        'stock' => 'Stock alerts',
        'segments' => 'Segments',
        'search' => 'Search & web',
    ];

    public function __construct(
        private readonly SalesAnalyticsService $analytics,
        private readonly StockService $stock,
    ) {}

    public function index(Request $request): View
    {
        $filters = AnalyticsFilters::fromRequest($request);
        $dimension = $this->dimension($request);
        $stockRisk = $this->analytics->stockRisk($filters, $this->stock);
        $customers = $this->analytics->customers($filters);

        $tab = array_key_exists((string) $request->query('tab'), self::TABS) ? (string) $request->query('tab') : 'overview';

        return view('admin.analytics.index', [
            'filters' => $filters,
            'tab' => $tab,
            'tabs' => collect(self::TABS)->map(fn ($label, $key) => ['label' => $label] + ($key === 'stock' && $stockRisk['counts']['out'] > 0
                ? ['count' => $stockRisk['counts']['out'], 'countLabel' => 'out of stock', 'live' => true]
                : []))->all(),
            'stores' => $this->stores(),
            'channels' => AnalyticsFilters::CHANNELS,
            'overview' => $this->analytics->overview($filters),
            'medicines' => $this->analytics->topMedicines($filters),
            'medicinesByRevenue' => $this->analytics->topMedicines($filters, 10, 'revenue'),
            'categories' => $this->analytics->categories($filters),
            'areas' => $this->analytics->areas($filters),
            'cities' => $this->analytics->cities($filters),
            'customers' => $customers,
            'stockRisk' => $stockRisk,
            'segments' => $this->analytics->segments($filters, $dimension),
            'dimension' => $dimension,
            'dimensions' => SalesAnalyticsService::DIMENSIONS,
        ]);
    }

    /**
     * The "Search & web" tab, loaded when first opened - it calls Google,
     * so it shouldn't slow the rest of the page down.
     */
    public function search(Request $request, SeoInsights $seo): View
    {
        $filters = AnalyticsFilters::fromRequest($request);

        return view('admin.analytics.search', [
            'd' => $seo->for($filters, $request->boolean('refresh')),
            'query' => $filters->query(),
            'canManage' => $request->user()->hasRole('Super Admin'),
        ]);
    }

    /** A drill-down sheet, returned as an HTML fragment for the side panel. */
    public function sheet(Request $request): View
    {
        $filters = AnalyticsFilters::fromRequest($request);
        $key = (string) $request->query('key', '');
        $query = $filters->query();

        return match ($request->query('type')) {
            'medicine' => view('admin.analytics.sheets.medicine', ['d' => $this->analytics->medicineDetail($filters, (int) $key), 'query' => $query]),
            'area' => view('admin.analytics.sheets.area', ['d' => $this->analytics->areaDetail($filters, $key), 'query' => $query]),
            'customer' => view('admin.analytics.sheets.customer', ['d' => $this->analytics->customerDetail($filters, $key), 'query' => $query]),
            'segment' => view('admin.analytics.sheets.segment', [
                'd' => $this->analytics->segmentDetail($filters, $this->dimension($request), $key),
                'query' => $query,
                'key' => $key,
            ]),
            default => abort(404),
        };
    }

    /** Any section as a CSV spreadsheet, honouring the page's filters. */
    public function export(Request $request, string $section): StreamedResponse
    {
        $f = AnalyticsFilters::fromRequest($request);
        $period = $f->from->format('Ymd').'-'.$f->to->format('Ymd');
        $money = fn ($v) => number_format((float) $v, 2, '.', '');
        $pct = fn ($v) => $v === null ? '' : $v.'%';

        [$name, $headers, $rows] = match ($section) {
            'trend' => (function () use ($f, $money) {
                $o = $this->analytics->overview($f);

                return ['sales-trend', [$o['trend']['granularity'] === 'day' ? 'Date' : 'Month', 'Orders', 'Revenue (INR)'],
                    collect($o['trend']['buckets'])->map(fn ($b) => [$b['key'], $b['orders'], $money($b['value'])])];
            })(),

            'medicines' => ['top-medicines',
                ['Rank', 'Medicine', 'Category', 'Prescription', 'Units sold', 'Revenue (INR)', 'Orders', 'Customers', 'Units (previous period)', 'Change'],
                $this->analytics->topMedicines($f, 5000)->map(fn ($r) => [
                    $r['rank'], $r['name'], $r['category'], $r['rx'] ? 'Rx' : 'OTC', $r['units'], $money($r['revenue']),
                    $r['orders'], $r['customers'], $r['previousUnits'], $pct($r['growth']),
                ])],

            'categories' => ['categories',
                ['Category', 'Units sold', 'Revenue (INR)', 'Orders'],
                $this->analytics->categories($f)->map(fn ($r) => [$r['label'], $r['units'], $money($r['value']), $r['orders']])],

            'areas' => ['areas',
                ['Rank', 'Pincode', 'City', 'Orders', 'Revenue (INR)', 'Customers', 'Avg order (INR)', 'Pickup / walk-in orders', 'Change in orders'],
                $this->analytics->areas($f, 5000)->map(fn ($r) => [
                    $r['rank'], $r['pincode'], $r['city'], $r['orders'], $money($r['value']), $r['customers'], $money($r['aov']), $r['atStore'], $pct($r['growth']),
                ])],

            'customers' => ['repeat-customers',
                ['Rank', 'Name', 'Mobile', 'Type', 'Orders', 'Spend (INR)', 'Avg order (INR)', 'Buys most', 'First order', 'Last order', 'Days since last order'],
                $this->analytics->customers($f, PHP_INT_MAX)['rows']->map(fn ($r) => [
                    $r['rank'], $r['name'], $r['mobile'], $r['type'] === 'walk-in' ? 'Walk-in' : 'Registered', $r['orders'], $money($r['revenue']),
                    $money($r['aov']), $r['favourite'], $r['firstAt'], $r['lastAt'], $r['daysSinceLast'],
                ])],

            'stock' => ['stock-alerts',
                ['Status', 'Medicine', 'Category', 'Store', 'Available now', 'Sold in period', 'Sold per day', 'Days of cover', 'Suggested reorder (30 days)'],
                $this->analytics->stockRisk($f, $this->stock)['rows']->map(fn ($r) => [
                    self::stockStatusLabel($r['status']), $r['name'], $r['category'], $r['store'], $r['available'], $r['units'],
                    $r['daily'], $r['cover'] ?? '', $r['reorder'],
                ])],

            'segments' => (function () use ($f, $request, $money) {
                $s = $this->analytics->segments($f, $this->dimension($request));

                return ['customer-segments',
                    ['Segment', 'Customers', 'Customers who also buy it', 'Revenue (INR)', 'Avg spend (INR)', 'Avg orders', 'Repeat customers', 'Loyal (70%+ of spend)'],
                    $s['segments']->map(fn ($r) => [$r['label'], $r['customers'], $r['reach'], $money($r['value']), $money($r['avgSpend']), $r['avgOrders'], $r['repeat'], $r['loyal'] ?? ''])];
            })(),

            'segment' => (function () use ($f, $request, $money) {
                $key = (string) $request->query('key', '');
                $d = $this->analytics->segmentDetail($f, $this->dimension($request), $key, $request->boolean('audience'));

                return ['segment-'.str($d['summary']['label'])->slug().($d['wholeAudience'] ? '-audience' : ''),
                    ['Name', 'Mobile', 'Type', 'Segment', 'Buys from', $d['dimension'] === 'rx' ? 'Share of spend on Rx' : 'Share of spend in segment', 'Orders', 'Spend (INR)', 'Last order'],
                    $d['members']->map(fn ($m) => [
                        $m['name'], $m['mobile'], $m['type'] === 'walk-in' ? 'Walk-in' : 'Registered', $m['segmentLabel'],
                        $d['dimension'] === 'rx' ? implode(' + ', array_map('strtoupper', $m['buysFrom'])) : implode(', ', $m['buysFrom']),
                        $m['share'] === null ? '' : $m['share'].'%', $m['orders'], $money($m['revenue']), $m['lastAt'],
                    ])];
            })(),

            default => abort(404),
        };

        return $this->csv("susthayan-{$name}-{$period}.csv", $headers, $rows);
    }

    public static function stockStatusLabel(string $status): string
    {
        return match ($status) {
            'out' => 'Out of stock',
            'critical' => 'Under 7 days',
            'low' => 'Under 14 days',
            default => 'Empty, no recent sales',
        };
    }

    private function dimension(Request $request): string
    {
        return $request->query('segment_by') === 'rx' ? 'rx' : 'category';
    }

    /** Head office first, then franchises by name. */
    private function stores()
    {
        return Franchise::query()
            ->orderByRaw('CASE WHEN type = ? THEN 0 ELSE 1 END', [Franchise::TYPE_HEAD_OFFICE])
            ->orderBy('name')
            ->get(['id', 'name', 'type']);
    }

    /** UTF-8 with a BOM so Excel shows ₹ and non-English names correctly. */
    private function csv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, array_values((array) $row));
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
