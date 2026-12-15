<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\Franchise\PurchaseOrderController;
use App\Models\Franchise;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\Request;

/**
 * The head office's own purchase orders - the admin buying from real-life
 * (super) suppliers to stock the head office. Everything else (approval,
 * goods receipt into stock, supplier invoice, payments) is the franchise
 * flow, unchanged.
 */
class HeadOfficePurchaseOrderController extends PurchaseOrderController
{
    protected function stockFranchiseId(Request $request): int
    {
        return Franchise::headOfficeId();
    }

    protected function routePrefix(): string
    {
        return 'admin.head-office.purchase-orders.';
    }

    protected function allowedSuppliers()
    {
        return Supplier::where('is_active', true)->where('is_super', true);
    }

    protected function guardPurchaseOrder(Request $request, PurchaseOrder $purchaseOrder): void
    {
        abort_unless((int) $purchaseOrder->franchise_id === Franchise::headOfficeId(), 404);
    }

    protected function viewData(): array
    {
        return ['poRoutes' => $this->routePrefix(), 'isHeadOffice' => true];
    }
}
