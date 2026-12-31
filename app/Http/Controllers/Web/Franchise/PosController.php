<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Franchise\CreatePosSaleRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\User;
use App\Services\Customers\CustomerService;
use App\Services\Inventory\StockService;
use App\Services\Pos\PosSaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/**
 * The walk-in counter. Admin\HeadOfficePosController reuses it for the
 * admin, selling as the head office straight from the catalogue.
 *
 * Every sale is made for a customer, found by mobile number at checkout:
 * an existing account gets the order in its history; an unknown number
 * becomes a new customer account first (same account they'll land in if
 * they ever log in to the app or website with that number). Only a sale
 * explicitly marked "no phone" stays an anonymous walk-in.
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
                'tax' => (float) ($price?->tax_percentage ?? 0),
                'prescription_required' => $product->prescription_required,
                'available' => $unlimited ? StockService::UNLIMITED : (int) ($stock[$product->id] ?? 0),
            ];
        })->filter(fn ($p) => $p['price'] !== null)->values();

        return view('franchise.pos.index', ['catalog' => $catalog] + $this->viewData($request));
    }

    /**
     * Checkout's phone box: is this number an existing customer? Global
     * lookup - customers aren't tied to one store - but a franchise
     * counter is shown less about them than the admin's.
     */
    public function lookupCustomer(Request $request, CustomerService $customers): JsonResponse
    {
        $mobile = CustomerService::normalizeMobile($request->query('phone'));

        if (! $mobile) {
            return response()->json(['valid' => false, 'found' => false]);
        }

        $user = User::where('mobile', $mobile)->first();

        if (! $user) {
            return response()->json(['valid' => true, 'found' => false, 'mobile' => $mobile]);
        }

        $summary = $customers->summary($user, $this->sellingFranchiseId($request));

        if (! $this->viewData($request)['catalogueMode']) {
            unset($summary['email']);
        }

        return response()->json([
            'valid' => true,
            'found' => true,
            'mobile' => $mobile,
            'disabled' => ! $user->is_active,
            'customer' => $summary,
        ]);
    }

    public function store(CreatePosSaleRequest $request, CustomerService $customers): RedirectResponse
    {
        $paymentMode = $request->validated('payment_mode') === 'cash' ? 'pos_cash' : $request->validated('payment_mode');

        try {
            // One transaction, so a sale that fails (stock, Rx) doesn't
            // leave a half-made customer account behind.
            [$order, $customer, $isNewCustomer] = DB::transaction(function () use ($request, $customers, $paymentMode) {
                [$customer, $isNewCustomer] = $this->resolveCustomer($request, $customers);

                $order = $this->service->sell(
                    staff: $request->user(),
                    items: $request->validated('items'),
                    paymentMode: $paymentMode,
                    customerId: $customer?->id,
                    walkInName: $customer ? null : $request->validated('walk_in_name'),
                    walkInPhone: $customer ? null : $request->validated('walk_in_phone'),
                    prescriptionNote: $request->validated('prescription_note'),
                    franchiseId: $this->sellingFranchiseId($request),
                );

                return [$order, $customer, $isNewCustomer];
            });
        } catch (InsufficientStockException|RuntimeException $e) {
            return back()->withErrors(['sale' => $e->getMessage()])->withInput();
        }

        $who = $customer ? ' for '.$customer->name.($isNewCustomer ? ' (new customer)' : '') : '';

        return redirect()->route($this->viewData($request)['posRoutes'].'index')
            ->with('success', "Sale #{$order->id} completed{$who} - ₹".number_format($order->total_amount, 2))
            ->with('sale_order_id', $order->id);
    }

    /**
     * @return array{0: ?User, 1: bool} the customer (null = anonymous walk-in) and whether it was created now
     */
    protected function resolveCustomer(CreatePosSaleRequest $request, CustomerService $customers): array
    {
        $phone = $request->validated('customer_phone');

        if ($customerId = $request->validated('customer_id')) {
            $customer = User::findOrFail($customerId);

            // The number was edited after the lookup - don't sell to the
            // wrong person.
            if ($phone && CustomerService::normalizeMobile($phone) !== $customer->mobile) {
                throw ValidationException::withMessages(['customer_phone' => 'The phone number changed after the customer was found - look them up again.']);
            }

            if (! $customer->is_active) {
                throw ValidationException::withMessages(['customer_phone' => 'This customer account has been disabled.']);
            }

            $customers->ensureCustomerRole($customer);

            return [$customer, false];
        }

        if ($phone) {
            return $customers->findOrCreate($phone, [
                'name' => $request->validated('new_customer_name'),
                'email' => $request->validated('new_customer_email'),
            ]);
        }

        return [null, false];
    }
}
