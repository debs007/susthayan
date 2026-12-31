<?php

namespace App\Http\Controllers\Web\Franchise;

use App\Http\Controllers\Controller;
use App\Http\Requests\Franchise\AssignDeliveryRequest;
use App\Http\Requests\Franchise\UpdateOrderStatusRequest;
use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\User;
use App\Services\Inventory\StockService;
use App\Services\Orders\OrderStatusService;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderStatusService $statuses,
        private readonly StockService $stock,
    ) {}

    public function index(Request $request): View
    {
        $orders = $this->ordersQuery($request)
            ->with(['items.product', 'deliveryAssignments', 'labTestBookings.labTest', 'labTestBookings.labCenter', 'appointmentBooking.doctor', 'appointmentBooking.hospital'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Delivery Agents at this same store, for the assign-delivery
        // dropdown - franchise.scope already keeps this whole controller
        // scoped to one franchise, so this is naturally just their own staff.
        $deliveryAgents = User::where('franchise_id', $request->user()->franchise_id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Delivery Agent'))
            ->get(['id', 'name']);

        $nextStatuses = $orders->mapWithKeys(fn (Order $order) => [
            $order->id => $this->statuses->franchiseOptions($order),
        ]);
        $suggestedStatuses = $orders->mapWithKeys(fn (Order $order) => [
            $order->id => $this->statuses->suggestedNext($order),
        ]);

        return view('franchise.orders.index', compact('orders', 'deliveryAgents', 'nextStatuses', 'suggestedStatuses'));
    }

    /** CSV of this store's orders, with the list's filters applied - opens directly in Excel. */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'orders-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows the rupee sign and names correctly

            fputcsv($out, ['Order #', 'Placed on', 'Customer', 'Mobile', 'Type', 'Fulfillment', 'Status', 'Items', 'Subtotal', 'Discount', 'Tax', 'Delivery charge', 'Total', 'Delivered on']);

            $this->ordersQuery($request)
                ->with('user:id,name,mobile')
                ->withSum('items', 'quantity')
                ->latest()
                ->lazy(500)
                ->each(fn (Order $order) => fputcsv($out, [
                    $order->id,
                    $order->created_at?->format('Y-m-d H:i'),
                    $order->user?->name ?? $order->walk_in_customer_name,
                    $order->user?->mobile ?? $order->walk_in_customer_phone,
                    str_replace('_', ' ', $order->order_type),
                    $order->fulfillment_type?->value,
                    str_replace('_', ' ', $order->status->value),
                    (int) $order->items_sum_quantity,
                    $order->subtotal_amount,
                    $order->discount_amount,
                    $order->tax_amount,
                    $order->delivery_charge,
                    $order->total_amount,
                    $order->delivered_at?->format('Y-m-d H:i'),
                ]));

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function ordersQuery(Request $request): Builder
    {
        $query = Order::where('franchise_id', $request->user()->franchise_id)
            ->whereNotIn('status', ['pending_payment'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = (string) $request->string('search');
                $term = '%'.$search.'%';
                $query->where(fn ($q) => $q->where('id', preg_replace('/^#?(HP-)?/i', '', $search))
                    ->orWhere('walk_in_customer_name', 'like', $term)
                    ->orWhere('walk_in_customer_phone', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('mobile', 'like', $term)));
            });

        return DateRange::apply($query, $request, 'orders.created_at');
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->franchise_id === $request->user()->franchise_id, 403);

        $order->load([
            'user:id,name,mobile',
            'address',
            'items.product',
            'deliveryAssignments.deliveryAgent',
            'labTestBookings.labTest',
            'labTestBookings.labCenter',
            'appointmentBooking.doctor',
            'appointmentBooking.hospital',
        ]);

        // Same per-item availability pattern as the API's own order list
        // (Api\Franchise\OrderFulfillmentController@index) - the
        // franchise here is already fixed to this order, so this can be
        // computed directly rather than needing a separate request.
        foreach ($order->items as $item) {
            $item->available_quantity = $this->stock->available($order->franchise_id, $item->product_id);
        }

        $deliveryAgents = User::where('franchise_id', $request->user()->franchise_id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Delivery Agent'))
            ->get(['id', 'name']);

        $nextStatuses = $this->statuses->franchiseOptions($order);
        $suggestedStatus = $this->statuses->suggestedNext($order);

        return view('franchise.orders.show', compact('order', 'deliveryAgents', 'nextStatuses', 'suggestedStatus'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        // Any status to any other, except that unpaid, cancelled and
        // refunded orders (and counter sales) are the admin's to change.
        if (! in_array($request->validated('status'), $this->statuses->franchiseOptions($order), true)) {
            return back()->withErrors(['status' => $order->status->value === $request->validated('status')
                ? 'The order already has that status.'
                : 'Only the admin can change the status of this order.']);
        }

        try {
            $message = $this->statuses->change($order, $request->validated('status'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('success', $message);
    }

    public function assignDelivery(AssignDeliveryRequest $request, Order $order): RedirectResponse
    {
        if ($order->status->value !== 'ready_for_dispatch') {
            return back()->withErrors(['delivery' => 'Only a ready-for-dispatch order can be assigned to a delivery agent.']);
        }

        if ($order->fulfillment_type->value !== 'delivery') {
            return back()->withErrors(['delivery' => "This is a {$order->fulfillment_type->value} order - it doesn't need a delivery assignment."]);
        }

        DeliveryAssignment::create([
            'order_id' => $order->id,
            'delivery_agent_id' => $request->validated('delivery_agent_id'),
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        return redirect()->route('franchise.orders.index')->with('success', "Order #{$order->id} assigned for delivery.");
    }
}
