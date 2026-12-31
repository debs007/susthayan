<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Prescription;
use App\Services\Reporting\RevenueSeries;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const int LOW_STOCK_THRESHOLD = 20;

    private const int URGENT_DAYS = 30;

    private const int APPROACHING_DAYS = 90;

    public function index(Request $request, RevenueSeries $revenue): View
    {
        $franchiseId = $request->user()->franchise_id;
        $today = today();

        $todaysOrders = Order::where('franchise_id', $franchiseId)
            ->whereDate('created_at', $today)
            ->whereNotIn('status', ['pending_payment'])
            ->count();

        $yesterdaysOrders = Order::where('franchise_id', $franchiseId)
            ->whereDate('created_at', $today->copy()->subDay())
            ->whereNotIn('status', ['pending_payment'])
            ->count();

        // This store's own queue: prescriptions routed here by delivery
        // pincode (or on its orders) still needing a review or an order.
        $pendingPrescriptions = Prescription::handledByFranchise($franchiseId)->needsAction((int) $franchiseId)->count();

        $lowStockCount = Inventory::where('franchise_id', $franchiseId)
            ->selectRaw('product_id, SUM(quantity - reserved_quantity) as available')
            ->groupBy('product_id')
            ->havingRaw('SUM(quantity - reserved_quantity) < ?', [self::LOW_STOCK_THRESHOLD])
            ->havingRaw('SUM(quantity - reserved_quantity) > 0')
            ->get()
            ->count();

        $recentOrders = Order::where('franchise_id', $franchiseId)
            ->whereNotIn('status', ['pending_payment'])
            ->with('user:id,name')
            ->latest()
            ->limit(6)
            ->get();

        $watchBatches = Inventory::where('franchise_id', $franchiseId)
            ->where('quantity', '>', 0)
            ->where('expiry_date', '<=', now()->addDays(self::APPROACHING_DAYS))
            ->with('product:id,name')
            ->orderBy('expiry_date')
            ->limit(6)
            ->get()
            ->map(function (Inventory $batch) {
                $daysToExpiry = (int) now()->diffInDays($batch->expiry_date, false);
                $batch->freshness = $daysToExpiry < self::URGENT_DAYS ? 'urgent' : 'approaching';
                $batch->days_to_expiry = $daysToExpiry;

                return $batch;
            });

        return view('franchise.dashboard', [
            'todaysOrderCount' => $todaysOrders,
            'orderChangeVsYesterday' => $todaysOrders - $yesterdaysOrders,
            'pendingPrescriptions' => $pendingPrescriptions,
            'lowStockCount' => $lowStockCount,
            'recentOrders' => $recentOrders,
            'watchBatches' => $watchBatches,
            ...$this->revenuePanel($request, $revenue, $franchiseId),
        ]);
    }

    /**
     * The three revenue views for the dashboard panel. Custom comes from
     * ?rev_from/&rev_to (capped at 36 months so a stray date can't build
     * a 400-bar chart); the 6-month and last-month views are always ready
     * so switching to them needs no reload.
     */
    private function revenuePanel(Request $request, RevenueSeries $revenue, ?int $franchiseId): array
    {
        [$from, $to] = DateRange::fromRequest($request, 'rev_');
        $custom = null;

        if ($from || $to) {
            $to ??= today();
            $from ??= $to->copy()->subDays(29);
            if ($from->lt($to->copy()->subMonthsNoOverflow(36))) {
                $from = $to->copy()->subMonthsNoOverflow(36)->startOfMonth();
            }
            $custom = $revenue->build($from, $to, $franchiseId);
        }

        $requested = $request->query('revenue');
        $active = in_array($requested, ['six', 'last', 'custom'], true) ? $requested : ($custom ? 'custom' : 'six');

        return [
            'revenueSix' => $revenue->lastSixMonths($franchiseId),
            'revenueLast' => $revenue->lastMonth($franchiseId),
            'revenueCustom' => $custom,
            'revenueTab' => $active,
        ];
    }
}
