<?php

namespace App\Http\Controllers\Web\Admin;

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
     * Two tabs on one page: customer orders (every Order across every
     * store) and franchise orders (purchase orders franchises raise with
     * suppliers). Each tab has its own filters and pagination, so
     * switching tabs never loses the other tab's place.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'franchise' ? 'franchise' : 'customer';

        $orders = $this->customerOrdersQuery($request)
            ->with(['user:id,name,mobile', 'franchise:id,name'])
            ->latest()
            ->paginate(30, ['*'], 'page')
            ->withQueryString()
            ->appends('tab', 'customer');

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
            'purchaseOrders' => $purchaseOrders,
            'franchises' => Franchise::orderBy('name')->get(['id', 'name']),
            'pendingOrderCount' => Order::where('status', OrderStatus::Confirmed)->count(),
            'pendingPurchaseOrderCount' => PurchaseOrder::where('status', PurchaseOrderStatus::PendingApproval)->count(),
        ]);
    }

    /** CSV of whichever tab is active, with that tab's filters applied - opens directly in Excel. */
    public function export(Request $request): StreamedResponse
    {
        $isFranchise = $request->query('tab') === 'franchise';
        $filename = ($isFranchise ? 'franchise-orders-' : 'customer-orders-').now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($request, $isFranchise) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM so Excel shows rupee signs and non-English names correctly.
            fwrite($out, "\xEF\xBB\xBF");

            if ($isFranchise) {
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

    private function customerOrdersQuery(Request $request): Builder
    {
        $query = Order::query()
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
            'franchise',
            'address',
            'items.product',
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
    public function updateStatus(Request $request, Order $order, OrderFulfillmentService $fulfillment, PaymentConfirmationService $paymentConfirmation): RedirectResponse
    {
        $newStatus = $request->string('new_status')->value();

        if ($newStatus === 'confirmed') {
            if ($order->status !== OrderStatus::PendingPayment) {
                return back()->with('error', 'Only a pending-payment order can be manually confirmed.');
            }

            // Same bypass mechanism checkout itself uses when payments are
            // off - a real payment record, run through the same
            // markSuccessful() every genuine payment goes through, rather
            // than a second, separate way of reaching "confirmed".
            $payment = CustomerPayment::create([
                'order_id' => $order->id,
                'amount' => $order->total_amount,
                'gateway' => 'admin_override',
                'status' => PaymentStatus::Initiated,
            ]);
            $paymentConfirmation->markSuccessful($payment);

            return back()->with('success', 'Order marked as confirmed.');
        }

        if (in_array($newStatus, ['preparing', 'ready_for_dispatch', 'out_for_delivery', 'delivered', 'picked_up'], true)) {
            try {
                $fulfillment->transition($order, $newStatus);
            } catch (RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            } catch (InsufficientStockException $e) {
                return back()->with('error', 'Insufficient stock to fulfil this order: '.$e->getMessage());
            }

            return back()->with('success', 'Order status updated.');
        }

        if ($newStatus === 'cancelled') {
            if (! $order->status->isCancellable()) {
                return back()->with('error', "An order at \"{$order->status->value}\" can no longer be cancelled.");
            }

            DB::transaction(function () use ($order) {
                // Stock is reserved when a franchise is assigned (pincode
                // auto-assignment or admin's assign()), and each line
                // records how much - releasing gives back exactly that, so
                // it's a safe no-op for an order that never reserved any.
                if ($order->franchise_id !== null) {
                    $this->stock->releaseForOrder($order);
                }

                $order->update(['status' => OrderStatus::Cancelled]);
            });

            return back()->with('success', 'Order cancelled.');
        }

        return back()->with('error', 'Unrecognised status.');
    }

    public function downloadInvoice(Order $order)
    {
        abort_unless($order->invoice, 404, 'No invoice has been generated for this order yet.');

        $order->load(['franchise', 'user', 'items.product', 'address']);

        return $this->invoices->renderPdf($order, $order->invoice)->download("invoice-{$order->invoice->invoice_number}.pdf");
    }
}
