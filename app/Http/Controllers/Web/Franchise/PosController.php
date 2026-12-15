<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Franchise\CreatePosSaleRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Services\Inventory\StockService;
use App\Services\Pos\PosSaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The walk-in counter. Admin\HeadOfficePosController reuses it for the
 * admin, selling as the head office straight from the catalogue.
 */
class PosController extends Controller
{
    public function __construct(protected readonly PosSaleService $service) {}

    /** The selling store. */
    protected function sellingFranchiseId(Request $request): int
    {
        return (int) $request->user()->franchise_id;
    }

    /** Whether every catalogue product can be sold regardless of stock. */
    protected function sellsFromCatalogue(Request $request, StockService $stockService): bool
    {
        // A super franchise's shelves are always full.
        return $stockService->isUnlimited($this->sellingFranchiseId($request));
    }

    protected function viewData(Request $request): array
    {
        return [
            'posRoutes' => 'franchise.pos.',
            'isPharmacist' => $request->user()->hasRole('Pharmacist'),
            'catalogueMode' => false,
        ];
    }

    public function index(Request $request, StockService $stockService): View
    {
        $franchiseId = $this->sellingFranchiseId($request);
        $unlimited = $this->sellsFromCatalogue($request, $stockService);

        $products = Product::query()->where('is_active', true)->get();
        $productIds = $products->pluck('id');

        $prices = ProductPrice::whereIn('product_id', $productIds)
            ->where(fn ($q) => $q->where('franchise_id', $franchiseId)->orWhereNull('franchise_id'))
            ->get()
            ->groupBy('product_id');

        $stock = Inventory::whereIn('product_id', $productIds)
            ->where('franchise_id', $franchiseId)
            ->selectRaw('product_id, SUM(quantity - reserved_quantity) as available')
            ->groupBy('product_id')
            ->pluck('available', 'product_id');

        // Flattened into plain arrays for the Alpine cart - the client
        // side needs price/stock/prescription-flag per product to build
        // the cart and validate quantities before ever hitting the server.
        $catalog = $products->map(function (Product $product) use ($prices, $stock, $franchiseId, $unlimited) {
            $productPrices = $prices->get($product->id, collect());
            $price = $productPrices->firstWhere('franchise_id', $franchiseId) ?? $productPrices->firstWhere('franchise_id', null);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'price' => $price?->selling_price,
                'prescription_required' => $product->prescription_required,
                'available' => $unlimited ? StockService::UNLIMITED : (int) ($stock[$product->id] ?? 0),
            ];
        })->filter(fn ($p) => $p['price'] !== null)->values();

        return view('franchise.pos.index', ['catalog' => $catalog] + $this->viewData($request));
    }

    public function store(CreatePosSaleRequest $request): RedirectResponse
    {
        $paymentMode = $request->validated('payment_mode') === 'cash' ? 'pos_cash' : $request->validated('payment_mode');

        try {
            $order = $this->service->sell(
                staff: $request->user(),
                items: $request->validated('items'),
                paymentMode: $paymentMode,
                customerId: $request->validated('customer_id'),
                walkInName: $request->validated('walk_in_name'),
                walkInPhone: $request->validated('walk_in_phone'),
                prescriptionNote: $request->validated('prescription_note'),
                franchiseId: $this->sellingFranchiseId($request),
            );
        } catch (InsufficientStockException|RuntimeException $e) {
            return back()->withErrors(['sale' => $e->getMessage()])->withInput();
        }

        return redirect()->route($this->viewData($request)['posRoutes'].'index')
            ->with('success', "Sale #{$order->id} completed - ₹".number_format($order->total_amount, 2))
            ->with('sale_order_id', $order->id);
    }
}
