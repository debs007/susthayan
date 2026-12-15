<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Http\Controllers\Controller;
use App\Support\DateRange;
use App\Http\Requests\Franchise\CaptureSupplierInvoiceRequest;
use App\Http\Requests\Franchise\CreatePurchaseOrderRequest;
use App\Http\Requests\Franchise\ReceiveGoodsRequest;
use App\Http\Requests\Franchise\RecordSupplierPaymentRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\Purchasing\GoodsReceiptService;
use App\Services\Purchasing\InvoiceMatchingService;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\Purchasing\SupplierPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Purchase orders for one store's stock. The franchise portal uses it for
 * the signed-in franchise (ordering from regular suppliers);
 * Admin\HeadOfficePurchaseOrderController reuses all of it for the head
 * office (ordering from super suppliers) by overriding the hooks below -
 * same views, same services, same flow.
 */
class PurchaseOrderController extends Controller
{
    public function __construct(
        protected readonly PurchaseOrderService $purchaseOrders,
        protected readonly GoodsReceiptService $goodsReceipts,
        protected readonly InvoiceMatchingService $invoices,
        protected readonly SupplierPaymentService $payments,
    ) {}

    /** Whose stock these purchase orders fill. */
    protected function stockFranchiseId(Request $request): int
    {
        return (int) $request->user()->franchise_id;
    }

    /** Route-name prefix the shared views link with. */
    protected function routePrefix(): string
    {
        return 'franchise.purchase-orders.';
    }

    /** Suppliers this store may order from - franchises use the regular ones. */
    protected function allowedSuppliers()
    {
        return Supplier::where('is_active', true)->where('is_super', false);
    }

    /** franchise.scope already confirms a franchise's PO is its own; the head office checks here. */
    protected function guardPurchaseOrder(Request $request, PurchaseOrder $purchaseOrder): void
    {
    }

    protected function viewData(): array
    {
        return ['poRoutes' => $this->routePrefix(), 'isHeadOffice' => false];
    }

    public function index(Request $request): View
    {
        $purchaseOrders = DateRange::apply(PurchaseOrder::query(), $request, 'purchase_orders.created_at')
            ->where('franchise_id', $this->stockFranchiseId($request))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->with(['supplier', 'items'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('franchise.purchase-orders.index', compact('purchaseOrders') + $this->viewData());
    }

    public function create(Request $request): View
    {
        $suppliers = $this->allowedSuppliers()->orderBy('name')->get(['id', 'name']);
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // From the order detail page's "create supply order for missing
        // items" link - a product_id/quantity pair per short item,
        // dropping anything malformed rather than letting a bad query
        // string break the form. Empty when nothing was passed, same as
        // before.
        $prefillItems = collect($request->input('prefill', []))
            ->filter(fn ($item) => isset($item['product_id'], $item['quantity']))
            ->map(fn ($item) => [
                'product_id' => (int) $item['product_id'],
                'ordered_qty' => (int) $item['quantity'],
                'expected_rate' => '',
            ])
            ->values()
            ->all();

        return view('franchise.purchase-orders.create', compact('suppliers', 'products', 'prefillItems') + $this->viewData());
    }

    public function store(CreatePurchaseOrderRequest $request): RedirectResponse
    {
        // Franchises order from regular suppliers; the head office only
        // from super suppliers.
        if (! $this->allowedSuppliers()->whereKey($request->validated('supplier_id'))->exists()) {
            return back()->withErrors(['supplier_id' => 'Pick one of the suppliers listed - that one isn\'t available here.'])->withInput();
        }

        $po = $this->purchaseOrders->create(
            creator: $request->user(),
            franchiseId: $this->stockFranchiseId($request),
            supplierId: $request->validated('supplier_id'),
            items: $request->validated('items'),
            expectedDate: $request->validated('expected_date'),
        );

        return redirect()->route($this->routePrefix().'show', $po)->with('success', "PO #{$po->id} created - awaiting approval.");
    }

    // franchise.scope confirms this PO belongs to the caller's franchise.
    public function show(Request $request, PurchaseOrder $purchaseOrder): View
    {
        $this->guardPurchaseOrder($request, $purchaseOrder);

        $purchaseOrder->load([
            'supplier', 'items.product', 'goodsReceipts.items.product', 'invoices.payments',
        ]);
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('franchise.purchase-orders.show', compact('purchaseOrder', 'products') + $this->viewData());
    }

    // role:Franchise Owner is applied on this route in routes/web.php - same separation of duties as the API.
    public function approve(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->guardPurchaseOrder($request, $purchaseOrder);

        try {
            $this->purchaseOrders->approve($purchaseOrder, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('success', "PO #{$purchaseOrder->id} approved.");
    }

    public function reject(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->guardPurchaseOrder($request, $purchaseOrder);

        try {
            $this->purchaseOrders->reject($purchaseOrder, $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('success', "PO #{$purchaseOrder->id} rejected.");
    }

    public function receiveGoods(ReceiveGoodsRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->guardPurchaseOrder($request, $purchaseOrder);

        try {
            $this->goodsReceipts->receive(
                $request->user(),
                $purchaseOrder,
                $request->validated('items'),
                $request->validated('received_date'),
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['grn' => $e->getMessage()])->withInput();
        }

        return redirect()->route($this->routePrefix().'show', $purchaseOrder)->with('success', 'Goods received - stock updated.');
    }

    public function captureInvoice(CaptureSupplierInvoiceRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->guardPurchaseOrder($request, $purchaseOrder);

        $this->invoices->capture(
            creator: $request->user(),
            supplierId: $request->validated('supplier_id'),
            purchaseOrderId: $request->validated('purchase_order_id'),
            goodsReceiptId: $request->validated('goods_receipt_id'),
            invoiceNumber: $request->validated('invoice_number'),
            invoiceDate: $request->validated('invoice_date'),
            invoiceAmount: $request->validated('invoice_amount'),
            gstAmount: $request->validated('gst_amount'),
            dueDate: $request->validated('due_date'),
        );

        return redirect()->route($this->routePrefix().'show', $purchaseOrder)->with('success', 'Invoice captured and auto-matched against the GRN.');
    }

    public function recordPayment(RecordSupplierPaymentRequest $request, PurchaseOrder $purchaseOrder, SupplierInvoice $invoice): RedirectResponse
    {
        $this->guardPurchaseOrder($request, $purchaseOrder);

        try {
            $this->payments->record(
                $invoice,
                $request->validated('amount'),
                $request->validated('payment_date'),
                $request->validated('payment_mode'),
                $request->validated('reference_number'),
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()->route($this->routePrefix().'show', $purchaseOrder)->with('success', 'Payment recorded.');
    }
}
