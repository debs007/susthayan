<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\Franchise\InventoryController;
use App\Models\Franchise;
use Illuminate\Http\Request;

/** The head office's stock, batch by batch - filled by head office purchase orders. */
class HeadOfficeStockController extends InventoryController
{
    protected function stockFranchiseId(Request $request): int
    {
        return Franchise::headOfficeId();
    }

    protected function viewData(): array
    {
        return ['stockRoute' => 'admin.head-office.stock', 'isHeadOffice' => true];
    }
}
