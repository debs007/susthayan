<?php

namespace App\Services\Reporting;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Revenue for the dashboard charts. Same definition the dashboard has
 * always used: delivered/picked-up orders, counted on the day they were
 * delivered, summed on total_amount.
 *
 * Queries one row per day (portable DATE() grouping) and rolls months up
 * in PHP, so it works the same on MySQL, SQLite and Postgres.
 */
class RevenueSeries
{
    private const array REVENUE_STATUSES = ['delivered', 'picked_up'];

    /** Custom ranges longer than this are shown per month instead of per day. */
    public const int MAX_DAILY_DAYS = 62;

    /**
     * @return array{
     *     granularity: 'day'|'month',
     *     from: CarbonImmutable, to: CarbonImmutable,
     *     buckets: list<array{key: string, label: string, full: string, value: float, orders: int, partial: bool}>,
     *     total: float, orders: int, average: float, previousTotal: float, changePercent: ?float
     * }
     */
    public function build(CarbonInterface $from, CarbonInterface $to, ?int $franchiseId = null, ?string $granularity = null): array
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->endOfDay();
        $granularity ??= $from->diffInDays($to) + 1 > self::MAX_DAILY_DAYS ? 'month' : 'day';

        $daily = $this->dailyTotals($from, $to, $franchiseId);
        $today = CarbonImmutable::today();

        $buckets = [];
        if ($granularity === 'month') {
            for ($month = $from->startOfMonth(); $month->lte($to); $month = $month->addMonthNoOverflow()) {
                $value = 0.0;
                $orders = 0;
                foreach ($daily as $day => $row) {
                    if (str_starts_with($day, $month->format('Y-m'))) {
                        $value += $row['value'];
                        $orders += $row['orders'];
                    }
                }
                $buckets[] = [
                    'key' => $month->format('Y-m'),
                    'label' => $month->format('M'),
                    'full' => $month->format('F Y'),
                    'value' => round($value, 2),
                    'orders' => $orders,
                    // The range doesn't cover the whole month (e.g. the current month so far).
                    'partial' => $month->lt($from) || $month->endOfMonth()->gt($to),
                ];
            }
        } else {
            for ($day = $from; $day->lte($to); $day = $day->addDay()) {
                $row = $daily[$day->toDateString()] ?? ['value' => 0.0, 'orders' => 0];
                $buckets[] = [
                    'key' => $day->toDateString(),
                    'label' => $day->format('j'),
                    'full' => $day->format('D, d M Y'),
                    'value' => round($row['value'], 2),
                    'orders' => $row['orders'],
                    'partial' => $day->isSameDay($today),
                ];
            }
        }

        $total = array_sum(array_column($buckets, 'value'));
        $orders = array_sum(array_column($buckets, 'orders'));

        // The equal-length window immediately before, for "vs previous period".
        $lengthDays = (int) $from->diffInDays($to->startOfDay()) + 1;
        $previousTotal = $this->total($from->subDays($lengthDays), $from->subSecond(), $franchiseId);

        return [
            'granularity' => $granularity,
            'from' => $from,
            'to' => $to,
            'buckets' => $buckets,
            'total' => round($total, 2),
            'orders' => $orders,
            'average' => $orders > 0 ? round($total / $orders, 2) : 0.0,
            'previousTotal' => $previousTotal,
            'changePercent' => $previousTotal > 0 ? round((($total - $previousTotal) / $previousTotal) * 100, 1) : null,
        ];
    }

    /** The last six calendar months, current (partial) month included. */
    public function lastSixMonths(?int $franchiseId = null): array
    {
        $today = CarbonImmutable::today();

        return $this->build($today->subMonthsNoOverflow(5)->startOfMonth(), $today, $franchiseId, 'month');
    }

    /** The previous full calendar month, day by day. */
    public function lastMonth(?int $franchiseId = null): array
    {
        $lastMonth = CarbonImmutable::today()->subMonthNoOverflow();

        return $this->build($lastMonth->startOfMonth(), $lastMonth->endOfMonth(), $franchiseId, 'day');
    }

    /** @return array<string, array{value: float, orders: int}> keyed by Y-m-d */
    private function dailyTotals(CarbonImmutable $from, CarbonImmutable $to, ?int $franchiseId): array
    {
        return $this->baseQuery($from, $to, $franchiseId)
            ->selectRaw('DATE(delivered_at) as day, SUM(total_amount) as revenue, COUNT(*) as order_count')
            ->groupBy(DB::raw('DATE(delivered_at)'))
            ->get()
            ->mapWithKeys(fn ($row) => [
                substr((string) $row->day, 0, 10) => ['value' => (float) $row->revenue, 'orders' => (int) $row->order_count],
            ])
            ->all();
    }

    private function total(CarbonImmutable $from, CarbonImmutable $to, ?int $franchiseId): float
    {
        return round((float) $this->baseQuery($from, $to, $franchiseId)->sum('total_amount'), 2);
    }

    private function baseQuery(CarbonImmutable $from, CarbonImmutable $to, ?int $franchiseId)
    {
        return Order::query()
            ->whereIn('status', self::REVENUE_STATUSES)
            ->whereBetween('delivered_at', [$from, $to])
            ->when($franchiseId, fn ($q) => $q->where('franchise_id', $franchiseId));
    }
}
