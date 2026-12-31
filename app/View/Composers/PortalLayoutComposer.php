<?php

namespace App\View\Composers;

use App\Enums\OrderStatus;
use App\Enums\PurchaseOrderStatus;
use App\Models\Order;
use App\Models\Prescription;
use App\Models\PurchaseOrder;
use App\Models\SupportQuery;
use Illuminate\View\View;

/**
 * Pending-work counts for the sidebar badges and the header chip.
 *
 * "Pending orders" means confirmed and not yet picked up for preparation -
 * the queue someone actually has to act on. Admin sees it network-wide
 * (plus how many of those still have no franchise); a franchise sees only
 * its own.
 */
class PortalLayoutComposer
{
    /** @var array<string, int>|null computed once per request, however many times the layout renders */
    private ?array $badges = null;

    public function compose(View $view): void
    {
        $view->with('navBadges', $this->badges ??= $this->counts());
    }

    /** @return array<string, int> */
    private function counts(): array
    {
        $user = auth('web')->user();

        if (! $user) {
            return [];
        }

        if ($user->hasAnyRole(['Super Admin', 'Accountant'])) {
            return [
                'orders' => Order::where('status', OrderStatus::Confirmed)->count(),
                'unassigned' => Order::where('status', OrderStatus::Confirmed)
                    ->where('order_type', 'product')
                    ->whereNull('franchise_id')
                    ->count(),
                'purchase_orders' => PurchaseOrder::where('status', PurchaseOrderStatus::PendingApproval)->count(),
                'head_office_pos' => PurchaseOrder::where('status', PurchaseOrderStatus::PendingApproval)
                    ->whereHas('franchise', fn ($q) => $q->where('type', \App\Models\Franchise::TYPE_HEAD_OFFICE))
                    ->count(),
                // Everything still to review or turn into an order - the
                // admin's own queue plus what's waiting at a franchise, so a
                // customer's request (first or repeat) always shows here
                // whoever it was routed to. Same as the page's two tabs added up.
                'prescriptions' => Prescription::needsAction()->count(),
                'support' => SupportQuery::where('status', 'open')->count(),
            ];
        }

        if (! $user->franchise_id) {
            return [];
        }

        return [
            'orders' => Order::where('franchise_id', $user->franchise_id)
                ->where('status', OrderStatus::Confirmed)
                ->count(),
            'purchase_orders' => PurchaseOrder::where('franchise_id', $user->franchise_id)
                ->where('status', PurchaseOrderStatus::PendingApproval)
                ->count(),
            // Routed to this store (or attached to its orders) and still
            // needing a review or an order made from it.
            'prescriptions' => Prescription::handledByFranchise($user->franchise_id)->needsAction((int) $user->franchise_id)->count(),
        ];
    }
}
