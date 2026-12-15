<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Web\Franchise\PosController;
use App\Models\Franchise;
use App\Services\Inventory\StockService;
use Illuminate\Http\Request;

/**
 * The admin's own walk-in counter. Sells as the head office, straight from
 * the catalogue: every active, priced product is sellable and stock never
 * blocks a sale (head office stock is drawn down where it has any).
 * Sales land in Orders like any other, as POS orders of the head office.
 */
class HeadOfficePosController extends PosController
{
    protected function sellingFranchiseId(Request $request): int
    {
        return Franchise::headOfficeId();
    }

    protected function sellsFromCatalogue(Request $request, StockService $stockService): bool
    {
        return true;
    }

    protected function viewData(Request $request): array
    {
        return [
            'posRoutes' => 'admin.pos.',
            // Only a Super Admin may ring up prescription medicines (with a note).
            'isPharmacist' => $request->user()->hasRole('Super Admin'),
            'catalogueMode' => true,
        ];
    }
}
