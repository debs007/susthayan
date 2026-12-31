<?php

namespace App\Services\Orders;

use App\Enums\DeliveryAssignmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusUpdated;
use App\Exceptions\InsufficientStockException;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Models\OrderItemBatch;
use App\Models\Product;
use App\Services\Inventory\StockService;
use App\Services\Invoicing\InvoiceService;
use App\Services\Payment\PaymentConfirmationService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Changing an order's status by hand, from any status to any other -
 * forwards, backwards or skipping steps. Used by the admin's order page,
 * the franchise's order pages and Claude (MCP).
 *
 * Whatever the jump, everything that hangs off the status ends up as if
 * the order had got there normally:
 *
 *  - Stock:    reserved while the order is being prepared, taken from the
 *              shelf once it has left the store, put back into the same
 *              batches if it's moved back or cancelled.
 *  - Payment:  leaving "pending payment" confirms the order; cash on
 *              delivery is collected at delivery, and due again if the
 *              delivery is undone.
 *  - Dates, invoice and the delivery agent's assignment follow along.
 *
 * The staff and delivery apps don't come through here: they report real
 * events one step at a time, through OrderFulfillmentService::transition(),
 * so a stale screen can't drag an order backwards.
 */
class OrderStatusService
{
    public const array STATUSES = [
        'pending_payment', 'confirmed', 'preparing', 'ready_for_dispatch',
        'out_for_delivery', 'delivered', 'picked_up', 'cancelled', 'refunded',
    ];

    /** What a franchise can set. Cancelling, refunding and undoing a payment stay with the admin. */
    public const array FRANCHISE_STATUSES = [
        'confirmed', 'preparing', 'ready_for_dispatch', 'out_for_delivery', 'delivered', 'picked_up',
    ];

    /** How far along each status is - cancelled and refunded aren't on the path. */
    private const array STEP = [
        'pending_payment' => 0, 'confirmed' => 1, 'preparing' => 2, 'ready_for_dispatch' => 3,
        'out_for_delivery' => 4, 'delivered' => 5, 'picked_up' => 5,
    ];

    /** Goods are off the shelf. */
    private const array SHIPPED = ['out_for_delivery', 'delivered', 'picked_up'];

    /** Goods are held for the order. */
    private const array HELD = ['confirmed', 'preparing', 'ready_for_dispatch'];

    public function __construct(
        private readonly StockService $stock,
        private readonly InvoiceService $invoices,
        private readonly PaymentConfirmationService $paymentConfirmation,
    ) {}

    /** The statuses a franchise can move this order to now - none while it's unpaid, cancelled or refunded, and none for counter sales. */
    public function franchiseOptions(Order $order): array
    {
        if ($order->fulfillment_type?->value === 'pos' || ! in_array($order->status->value, self::FRANCHISE_STATUSES, true)) {
            return [];
        }

        return array_values(array_diff(self::FRANCHISE_STATUSES, [$order->status->value]));
    }

    /** The usual next step, to preselect - null once the order is complete or off the path. */
    public function suggestedNext(Order $order): ?string
    {
        $isDelivery = $order->fulfillment_type?->value === 'delivery';

        return match ($order->status) {
            OrderStatus::PendingPayment => 'confirmed',
            OrderStatus::Confirmed => 'preparing',
            OrderStatus::Preparing => 'ready_for_dispatch',
            OrderStatus::ReadyForDispatch => $isDelivery ? 'out_for_delivery' : 'picked_up',
            OrderStatus::OutForDelivery => 'delivered',
            default => null,
        };
    }

    /**
     * @return string what happened, for a flash message
     *
     * @throws RuntimeException when the order can't go there, in which case nothing changes
     */
    public function change(Order $order, string $newStatus): string
    {
        $target = OrderStatus::tryFrom($newStatus) ?? throw new RuntimeException('Unrecognised status.');

        [$from, $notes] = DB::transaction(function () use ($order, $target) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if ($from === $target) {
                throw new RuntimeException("Order #{$locked->id} is already ".self::label($target).'.');
            }

            return [$from, $this->move($locked, $from, $target)];
        });

        $order->refresh();

        OrderStatusUpdated::dispatch($order);

        return trim("Order #{$order->id} moved from ".self::label($from).' to '.self::label($target).'. '.implode(' ', $notes));
    }

    /** @return list<string> anything worth telling the person who did it */
    private function move(Order $order, OrderStatus $from, OrderStatus $target): array
    {
        $notes = [];

        // Read before anything moves: whether goods are off the shelf now.
        // The batch trail also covers an order refunded after it shipped.
        $isOut = in_array($from->value, self::SHIPPED, true)
            || OrderItemBatch::whereIn('order_item_id', $order->items()->select('id'))->exists();

        // Coming from unpaid, cancelled or refunded into the working
        // statuses: confirm first, which also hands an unassigned order to
        // the store serving its pincode.
        $isActive = isset(self::STEP[$target->value]) && $target !== OrderStatus::PendingPayment;
        $wasActive = isset(self::STEP[$from->value]) && $from !== OrderStatus::PendingPayment;

        if ($isActive && ! $wasActive) {
            $this->confirm($order);
            $order->refresh();
        }

        $order->load('items');

        $notes = [...$notes, ...$this->moveStock($order, $from, $target, $isOut)];
        $notes = [...$notes, ...$this->movePayment($order, $from, $target)];
        $this->moveDelivery($order, $target);

        $order->update(['status' => $target, ...$this->timestamps($order, $target)]);

        if ($target->isFulfilled()) {
            $this->invoices->generateFor($order->fresh());
        }

        return $notes;
    }

    /**
     * Same mechanism checkout uses when payments are off - a real payment
     * record run through the one path every payment goes through. Skipped
     * when the order is already paid or is cash on delivery, so reopening
     * a cancelled order doesn't record its money twice.
     */
    private function confirm(Order $order): void
    {
        $alreadySettled = $order->payments()
            ->where(fn ($q) => $q
                ->where('status', PaymentStatus::Success)
                ->orWhere(fn ($cod) => $cod->where('gateway', 'cod')->where('status', PaymentStatus::Pending)))
            ->exists();

        if ($alreadySettled) {
            $this->paymentConfirmation->confirmOrder($order);

            return;
        }

        $this->paymentConfirmation->markSuccessful(CustomerPayment::create([
            'order_id' => $order->id,
            'amount' => $order->total_amount,
            'gateway' => 'admin_override',
            'status' => PaymentStatus::Initiated,
        ]));
    }

    /** @return list<string> */
    private function moveStock(Order $order, OrderStatus $from, OrderStatus $target, bool $isOut): array
    {
        if ($order->items->isEmpty()) {
            return [];
        }

        // A refund after the goods left says nothing about whether they
        // came back (and could be sold again), so that stock stays out.
        $shouldBeOut = in_array($target->value, self::SHIPPED, true)
            || ($target === OrderStatus::Refunded && $isOut);

        if ($shouldBeOut) {
            if ($isOut) {
                return [];
            }

            if ($order->franchise_id === null) {
                throw new RuntimeException('Assign this order to a store first - it needs one to take the stock from.');
            }

            try {
                $this->stock->fulfillOrder($order);
            } catch (InsufficientStockException $e) {
                $name = Product::whereKey($e->productId)->value('name') ?? "product #{$e->productId}";

                throw new RuntimeException("Not enough stock at the store: {$name} needs {$e->requested}, {$e->available} on the shelf.", 0, $e);
            }

            return [];
        }

        $notes = [];

        if ($isOut && $this->stock->returnForOrder($order) > 0) {
            $notes[] = 'Its stock is back on the shelf.';
        }

        if ($order->franchise_id !== null) {
            if (! in_array($target->value, self::HELD, true)) {
                $this->stock->releaseForOrder($order->load('items'));
            } elseif ($isOut || ! in_array($from->value, self::HELD, true)) {
                // Confirming may already have reserved it (when it was
                // assigned just now) - don't hold it twice.
                $order->load('items');
                if ((int) $order->items->sum('reserved_quantity') === 0) {
                    $this->stock->reserveForOrder($order);
                }
            }
        }

        return $notes;
    }

    /** @return list<string> */
    private function movePayment(Order $order, OrderStatus $from, OrderStatus $target): array
    {
        $cod = $order->payments()->where('gateway', 'cod');

        if ($target->isFulfilled()) {
            // Cash on delivery: the money changes hands at the door.
            $cod->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Success, 'updated_at' => now()]);

            return [];
        }

        // The delivery is undone (or a refunded order is reopened) - the
        // cash is due again.
        if (($from->isFulfilled() || $from === OrderStatus::Refunded) && $target !== OrderStatus::Refunded) {
            $undone = $cod->where('status', PaymentStatus::Success)
                ->update(['status' => PaymentStatus::Pending, 'updated_at' => now()]);

            if ($undone > 0) {
                return ['The cash on delivery is marked as not collected.'];
            }
        }

        $isPaid = $order->payments()->where('status', PaymentStatus::Success)->exists();

        return match (true) {
            $target === OrderStatus::Refunded => ['This only marks the order - no money was sent back.'],
            $target === OrderStatus::Cancelled && $isPaid => ['It was already paid - the money isn\'t refunded automatically.'],
            default => [],
        };
    }

    /** Keeps the delivery agent's list in step, so an order isn't left there after it's done or called back. */
    private function moveDelivery(Order $order, OrderStatus $target): void
    {
        $assignment = $order->deliveryAssignments()->latest('id')->first();

        if (! $assignment || $assignment->status === DeliveryAssignmentStatus::Failed) {
            return;
        }

        $assignment->update(match ($target) {
            OrderStatus::Delivered, OrderStatus::PickedUp => [
                'status' => DeliveryAssignmentStatus::Delivered,
                'delivered_at' => $assignment->delivered_at ?? now(),
            ],
            OrderStatus::OutForDelivery => [
                'status' => DeliveryAssignmentStatus::PickedUp,
                'picked_up_at' => $assignment->picked_up_at ?? now(),
                'delivered_at' => null,
            ],
            OrderStatus::Cancelled, OrderStatus::Refunded => $assignment->status === DeliveryAssignmentStatus::Delivered
                ? []
                : ['status' => DeliveryAssignmentStatus::Failed, 'failure_reason' => 'Order '.$target->value],
            default => ['status' => DeliveryAssignmentStatus::Assigned, 'picked_up_at' => null, 'delivered_at' => null],
        });
    }

    /**
     * Stamps the status reached and clears the ones after it. A date the
     * order already has is kept - correcting "delivered" to "picked up"
     * shouldn't move the sale to another day. Cancelled and refunded keep
     * every date as history (reports go by status first).
     */
    private function timestamps(Order $order, OrderStatus $target): array
    {
        $step = self::STEP[$target->value] ?? null;

        if ($step === null) {
            return [];
        }

        $columns = ['confirmed_at' => 1, 'prepared_at' => 2, 'out_for_delivery_at' => 4, 'delivered_at' => 5];
        $dates = [];

        foreach ($columns as $column => $columnStep) {
            if ($columnStep > $step) {
                $dates[$column] = null;
            } elseif ($columnStep === $step) {
                $dates[$column] = $order->{$column} ?? now();
            }
        }

        return $dates;
    }

    private static function label(OrderStatus $status): string
    {
        return '"'.str_replace('_', ' ', $status->value).'"';
    }
}
