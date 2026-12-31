<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\CustomerPayment;
use App\Models\Franchise;
use App\Enums\PurchaseOrderStatus;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Services\Inventory\StockService;
use App\Services\Invoicing\InvoiceService;
use App\Services\Orders\OrderStatusService;
use App\Services\Orders\FranchiseAssignmentService;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Payment\PaymentConfirmationService;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly StockService $stock,
        private readonly InvoiceService $invoices,
    ) {}


    /**
     * Three tabs on one page: customer orders (app, website, phone
     * orders), walk-in sales rung up at POS counters (every franchise and
     * the head office), and franchise orders (purchase orders franchises
     * raise with suppliers). Each tab has its own filters and pagination,
     * so switching tabs never loses another tab's place.
     */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['franchise', 'pos'], true) ? $request->query('tab') : 'customer';

        $orders = $this->customerOrdersQuery($request)
            ->with(['user:id,name,mobile', 'franchise:id,name', 'creator:id,name'])
            ->latest()
            ->paginate(30, ['*'], 'page')
            ->withQueryString()
            ->appends('tab', 'customer');

        $posQuery = $this->posOrdersQuery($request);

        $posOrders = (clone $posQuery)
            ->with(['user:id,name,mobile', 'franchise:id,name,type', 'creator:id,name', 'payments:id,order_id,payment_mode,status'])
            ->withCount('items')
            ->latest()
            ->paginate(30, ['*'], 'pos_page')
            ->withQueryString()
            ->appends('tab', 'pos');

        $posTotals = (clone $posQuery)->toBase()
            ->selectRaw('COUNT(*) as sales, COALESCE(SUM(total_amount), 0) as revenue, COUNT(DISTINCT franchise_id) as stores, SUM(CASE WHEN user_id IS NULL THEN 1 ELSE 0 END) as anonymous')
            ->first();

        $purchaseOrders = $this->purchaseOrdersQuery($request)
            ->with(['supplier:id,name', 'franchise:id,name'])
            ->withCount('items')
            ->latest()
            ->paginate(30, ['*'], 'po_page')
            ->withQueryString()
            ->appends('tab', 'franchise');

        return view('admin.orders.index', [
            'tab' => $tab,
            'orders' => $orders,
            'posOrders' => $posOrders,
            'posTotals' => $posTotals,
            'purchaseOrders' => $purchaseOrders,
            'franchises' => Franchise::orderBy('name')->get(['id', 'name', 'type']),
            'pendingOrderCount' => Order::where('status', OrderStatus::Confirmed)->count(),
            'todayPosCount' => Order::where('fulfillment_type', FulfillmentType::Pos)->whereDate('created_at', today())->count(),
            'pendingPurchaseOrderCount' => PurchaseOrder::where('status', PurchaseOrderStatus::PendingApproval)->count(),
        ]);
    }

    /** CSV of whichever tab is active, with that tab's filters applied - opens directly in Excel. */
    public function export(Request $request): StreamedResponse
    {
        $isFranchise = $request->query('tab') === 'franchise';
        $isPos = $request->query('tab') === 'pos';
        $filename = ($isFranchise ? 'franchise-orders-' : ($isPos ? 'walk-in-sales-' : 'customer-orders-')).now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($request, $isFranchise, $isPos) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel shows rupee signs and non-English names correctly.
            fwrite($out, "\xEF\xBB\xBF");

            if ($isPos) {
                fputcsv($out, ['Order #', 'Sold on', 'Store', 'Store type', 'Sold by', 'Customer', 'Mobile', 'Customer type', 'Items', 'Payment mode', 'Subtotal', 'Discount', 'Tax', 'Total', 'Prescription note']);

                $this->posOrdersQuery($request)
                    ->with(['user:id,name,mobile', 'franchise:id,name,type', 'creator:id,name', 'payments:id,order_id,payment_mode,status'])
                    ->withCount('items')
                    ->latest()
                    ->lazy(500)
                    ->each(fn (Order $order) => fputcsv($out, [
                        $order->id,
                        $order->created_at?->format('Y-m-d H:i'),
                        $order->franchise?->name,
                        match ($order->franchise?->type) { Franchise::TYPE_HEAD_OFFICE => 'Head office', Franchise::TYPE_SUPER => 'Super franchise', null => '', default => 'Franchise' },
                        $order->creator?->name,
                        $order->user?->name ?? $order->walk_in_customer_name,
                        $order->user?->mobile ?? $order->walk_in_customer_phone,
                        $order->user_id ? 'Registered' : 'Anonymous walk-in',
                        $order->items_count,
                        self::posPaymentLabel($order->payments->first()?->payment_mode),
                        $order->subtotal_amount,
                        $order->discount_amount,
                        $order->tax_amount,
                        $order->total_amount,
                        $order->prescription_note,
                    ]));
            } elseif ($isFranchise) {
                fputcsv($out, ['PO #', 'Raised on', 'Franchise', 'Supplier', 'Items', 'Total amount', 'Status', 'Expected date', 'Approved on']);

                $this->purchaseOrdersQuery($request)
                    ->with(['supplier:id,name', 'franchise:id,name'])
                    ->withCount('items')
                    ->latest()
                    ->lazy(500)
                    ->each(fn (PurchaseOrder $po) => fputcsv($out, [
                        $po->id,
                        $po->created_at?->format('Y-m-d H:i'),
                        $po->franchise?->name,
                        $po->supplier?->name,
                        $po->items_count,
                        $po->total_amount,
                        str_replace('_', ' ', $po->status->value),
                        $po->expected_date?->format('Y-m-d'),
                        $po->approved_at?->format('Y-m-d H:i'),
                    ]));
            } else {
                fputcsv($out, ['Order #', 'Placed on', 'Customer', 'Mobile', 'Franchise', 'Type', 'Fulfillment', 'Status', 'Subtotal', 'Discount', 'Tax', 'Delivery charge', 'Total', 'Delivery pincode', 'Delivered on']);

                $this->customerOrdersQuery($request)
                    ->with(['user:id,name,mobile', 'franchise:id,name', 'address:id,pincode'])
                    ->latest()
                    ->lazy(500)
                    ->each(fn (Order $order) => fputcsv($out, [
                        $order->id,
                        $order->created_at?->format('Y-m-d H:i'),
                        $order->user?->name ?? $order->walk_in_customer_name,
                        $order->user?->mobile ?? $order->walk_in_customer_phone,
                        $order->franchise?->name,
                        str_replace('_', ' ', $order->order_type),
                        $order->fulfillment_type?->value,
                        str_replace('_', ' ', $order->status->value),
                        $order->subtotal_amount,
                        $order->discount_amount,
                        $order->tax_amount,
                        $order->delivery_charge,
                        $order->total_amount,
                        $order->address?->pincode,
                        $order->delivered_at?->format('Y-m-d H:i'),
                    ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Counter sales get their own tab, so this is app / website / phone orders only. */
    private function customerOrdersQuery(Request $request): Builder
    {
        $query = Order::query()
            ->where(fn ($q) => $q->whereNull('fulfillment_type')->orWhere('fulfillment_type', '!=', FulfillmentType::Pos->value))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('order_type'), fn ($q) => $q->where('order_type', $request->string('order_type')))
            ->when($request->filled('franchise_id'), fn ($q) => $q->where('franchise_id', $request->integer('franchise_id')))
            ->when($request->boolean('unassigned'), fn ($q) => $q->whereNull('franchise_id')->where('order_type', 'product'))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = (string) $request->string('search');
                $term = '%'.$search.'%';
                // "#1042" and "#HP-1042" (how ids are shown) both find order 1042.
                $query->where(fn ($q) => $q->where('id', preg_replace('/^#?(HP-)?/i', '', $search))
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('mobile', 'like', $term)));
            });

        return DateRange::apply($query, $request, 'orders.created_at');
    }

    /** Walk-in sales at every POS counter - franchises and the head office. */
    private function posOrdersQuery(Request $request): Builder
    {
        $query = Order::query()
            ->where('fulfillment_type', FulfillmentType::Pos)
            ->when($request->filled('pos_franchise_id'), fn ($q) => $q->where('franchise_id', $request->integer('pos_franchise_id')))
            ->when($request->filled('pos_customer'), fn ($q) => $request->query('pos_customer') === 'anonymous' ? $q->whereNull('user_id') : $q->whereNotNull('user_id'))
            ->when($request->filled('pos_payment'), fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('payment_mode', $request->string('pos_payment'))))
            ->when($request->boolean('pos_rx'), fn ($q) => $q->where('requires_prescription', true))
            ->when($request->filled('pos_search'), function ($query) use ($request) {
                $search = (string) $request->string('pos_search');
                $term = '%'.$search.'%';
                $query->where(fn ($q) => $q->where('id', preg_replace('/^#?(HP-)?/i', '', $search))
                    ->orWhere('walk_in_customer_name', 'like', $term)
                    ->orWhere('walk_in_customer_phone', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('mobile', 'like', $term))
                    ->orWhereHas('creator', fn ($u) => $u->where('name', 'like', $term)));
            });

        return DateRange::apply($query, $request, 'orders.created_at', 'pos_');
    }

    public static function posPaymentLabel(?string $mode): string
    {
        return match ($mode) {
            'pos_cash' => 'Cash',
            'upi' => 'UPI',
            'card' => 'Card',
            null => '-',
            default => ucfirst(str_replace('_', ' ', $mode)),
        };
    }

    private function purchaseOrdersQuery(Request $request): Builder
    {
        $query = PurchaseOrder::query()
            ->when($request->filled('po_status'), fn ($q) => $q->where('status', $request->string('po_status')))
            ->when($request->filled('po_franchise_id'), fn ($q) => $q->where('franchise_id', $request->integer('po_franchise_id')))
            ->when($request->filled('po_search'), function ($query) use ($request) {
                $search = (string) $request->string('po_search');
                $query->where(fn ($q) => $q->where('id', preg_replace('/^#?(PO-?)?/i', '', $search))
                    ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$search.'%')));
            });

        return DateRange::apply($query, $request, 'purchase_orders.created_at', 'po_');
    }

    /**
     * Enriched detail - every line item, the full payment history (not
     * just the latest one - a failed attempt followed by a successful
     * retry should both be visible here), and whichever
     * booking/appointment detail applies to this specific order_type,
     * same shape OrderResource already exposes to the app.
     */
    public function show(Order $order): View
    {
        $order->load([
            'user',
            'creator',
            'franchise',
            'address',
            'items.product',
            'prescription:id,created_at',
            'payments',
            'deliveryAssignments.deliveryAgent',
            'labTestBooking.labTest',
            'labTestBooking.labCenter',
            'labTestBookings.labTest',
            'labTestBookings.labCenter',
            'appointmentBooking.doctor',
            'appointmentBooking.hospital',
        ]);

        $franchises = Franchise::where('status', 'active')->orderBy('name')->get();

        // Who serves this delivery pincode - shown as the suggested pick,
        // and how an auto-assigned order is labelled as such.
        $pincodeFranchise = $order->order_type === 'product'
            ? app(FranchiseAssignmentService::class)->franchiseForPincode($order->address?->pincode)
            : null;

        $canReassign = $order->franchise_id !== null
            && in_array($order->status->value, FranchiseAssignmentService::REASSIGNABLE_STATUSES, true);

        return view('admin.orders.show', compact('order', 'franchises', 'pincodeFranchise', 'canReassign'));
    }

    /**
     * Per-item availability at a candidate franchise, for the confirmation
     * modal shown before assign() is actually submitted - lets the admin
     * see exactly what's short before deciding whether to proceed with
     * this franchise anyway, or pick a better-stocked one instead.
     */
    public function availability(Request $request, Order $order): JsonResponse
    {
        $request->validate(['franchise_id' => ['required', 'integer', 'exists:franchises,id']]);

        $franchiseId = $request->integer('franchise_id');
        $order->loadMissing('items.product');

        $items = $order->items->map(function ($item) use ($franchiseId) {
            $available = $this->stock->available($franchiseId, $item->product_id);

            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? "Product #{$item->product_id}",
                'quantity_needed' => $item->quantity,
                'quantity_available' => $available,
                'is_available' => $available >= $item->quantity,
                // Super franchise - shelves always full.
                'unlimited' => $available >= StockService::UNLIMITED,
            ];
        });

        return response()->json(['data' => $items]);
    }

    /**
     * The actual counterpart to orders no longer picking a franchise at
     * checkout - this is the first point a franchise is checked against
     * this order's items at all, since placeOrder() never checked stock
     * (there was no franchise to check it against yet). Assignment itself
     * is never blocked by stock - the admin already saw per-item
     * availability via availability() above before choosing to proceed.
     */
    public function assign(Request $request, Order $order, FranchiseAssignmentService $assignment): RedirectResponse
    {
        $request->validate(['franchise_id' => ['required', 'integer', Rule::exists('franchises', 'id')->where('status', 'active')]]);

        $wasAssigned = $order->franchise_id !== null;

        try {
            // Handles both first-time assignment and moving an already
            // assigned (e.g. auto-assigned by pincode) order elsewhere -
            // the old franchise's reservation is released first.
            $assignment->assign($order, $request->integer('franchise_id'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', $wasAssigned ? 'Order moved to the new franchise.' : 'Order assigned to franchise.');
    }

    /**
     * General-purpose status override for admin - distinct from the
     * franchise-scoped, sequential flow franchise staff use
     * (OrderFulfillmentService, still the one enforcing valid preparing ->
     * ... -> delivered/picked_up transitions). Admin needs the ability to
     * step outside that sequence: manually confirm a stuck payment, or
     * cancel at any cancellable point.
     */
    public function updateStatus(Request $request, Order $order, OrderStatusService $statuses): RedirectResponse
    {
        try {
            $message = $statuses->change($order, $request->string('new_status')->value());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    public function downloadInvoice(Order $order)
    {
        abort_unless($order->invoice, 404, 'No invoice has been generated for this order yet.');

        $order->load(['franchise', 'user', 'items.product', 'address']);

        return $this->invoices->renderPdf($order, $order->invoice)->download("invoice-{$order->invoice->invoice_number}.pdf");
    }
}
