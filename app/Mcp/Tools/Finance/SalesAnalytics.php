<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Services\Inventory\StockService;
use App\Services\Reporting\AnalyticsFilters;
use App\Services\Reporting\SalesAnalyticsService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('The Analytics page numbers across the head office and every franchise: overview (revenue, orders, average bill, new vs returning, by channel, vs previous period), top_medicines, categories, areas (by pincode), cities, customers, stock_risk (fast sellers running low), segments, or the detail of one medicine / area / customer. Defaults to the last 30 days.')]
class SalesAnalytics extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'view' => $schema->string()->enum(['overview', 'top_medicines', 'categories', 'areas', 'cities', 'customers', 'stock_risk', 'segments', 'medicine_detail', 'area_detail', 'customer_detail'])->required(),
            'from' => $schema->string()->description('YYYY-MM-DD, default 30 days ago (max 2 years back).'),
            'to' => $schema->string()->description('YYYY-MM-DD, default today.'),
            'franchise_id' => $schema->integer()->description('One store only.'),
            'channel' => $schema->string()->enum(array_keys(AnalyticsFilters::CHANNELS)),
            'key' => $schema->string()->description('For the *_detail views: product id, pincode, or customer identity (as returned by customers).'),
            'rank_by' => $schema->string()->enum(['units', 'revenue'])->description('For top_medicines.'),
            'dimension' => $schema->string()->enum(['category', 'rx'])->description('For segments: medicine category, or prescription vs OTC.'),
            'limit' => $schema->integer(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'franchise_id' => ['nullable', 'integer'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $to = (! empty($data['to']) ? CarbonImmutable::parse($data['to']) : CarbonImmutable::today())->endOfDay();
        $from = (! empty($data['from']) ? CarbonImmutable::parse($data['from']) : $to->subDays(29))->startOfDay();
        if ($from->lt($to->subYears(2))) {
            $from = $to->subYears(2)->startOfDay();
        }

        $channel = $request->get('channel');
        $filters = new AnalyticsFilters($from, $to, $data['franchise_id'] ?? null, array_key_exists((string) $channel, AnalyticsFilters::CHANNELS) ? $channel : null);
        $analytics = app(SalesAnalyticsService::class);
        $limit = $data['limit'] ?? null;
        $key = (string) $request->get('key', '');

        $result = match ($request->get('view')) {
            'overview' => $analytics->overview($filters),
            'top_medicines' => $analytics->topMedicines($filters, $limit ?? 50, $request->get('rank_by') === 'revenue' ? 'revenue' : 'units'),
            'categories' => $analytics->categories($filters),
            'areas' => $analytics->areas($filters, $limit ?? 50),
            'cities' => $analytics->cities($filters),
            'customers' => $analytics->customers($filters, $limit ?? 100),
            'stock_risk' => $analytics->stockRisk($filters, app(StockService::class)),
            'segments' => $analytics->segments($filters, (string) ($request->get('dimension') ?: 'category')),
            'medicine_detail' => $analytics->medicineDetail($filters, (int) $key),
            'area_detail' => $analytics->areaDetail($filters, $key),
            'customer_detail' => $analytics->customerDetail($filters, $key),
        };

        return $this->json([
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'franchise_id' => $filters->franchiseId,
            'channel' => $filters->channel,
            'data' => $result,
        ]);
    }
}
