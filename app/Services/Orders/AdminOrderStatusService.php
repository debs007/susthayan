<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Services\Inventory\StockService;
use App\Services\Payment\PaymentConfirmationService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The admin's "change status" action on an order - used by the order page
 * and by Claude (MCP), so both behave identically.
 */
class AdminOrderStatusService
{
    public const STATUSES = ['confirmed', 'preparing', 'ready_for_dispatch', 'out_for_delivery', 'delivered', 'picked_up', 'cancelled'];

    public function __construct(
        private readonly OrderFulfillmentService $fulfillment,
        private readonly PaymentConfirmationService $paymentConfirmation,
        private readonly StockService $stock,
    ) {}

    /**
     * @return string what happened, for a flash message
     *
     * @throws RuntimeException when the change isn't allowed
     */
    public function change(Order $order, string $newStatus): string
    {
        if ($newStatus === 'confirmed') {
            if ($order->status !== OrderStatus::PendingPayment) {
                throw new RuntimeException('Only a pending-payment order can be manually confirmed.');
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
            $this->paymentConfirmation->markSuccessful($payment);

            return 'Order marked as confirmed.';
        }

        if (in_array($newStatus, ['preparing', 'ready_for_dispatch', 'out_for_delivery', 'delivered', 'picked_up'], true)) {
            try {
                $this->fulfillment->transition($order, $newStatus);
            } catch (InsufficientStockException $e) {
                throw new RuntimeException('Insufficient stock to fulfil this order: '.$e->getMessage(), 0, $e);
            }

            return 'Order status updated.';
        }

        if ($newStatus === 'cancelled') {
            if (! $order->status->isCancellable()) {
                throw new RuntimeException("An order at \"{$order->status->value}\" can no longer be cancelled.");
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

            return 'Order cancelled.';
        }

        throw new RuntimeException('Unrecognised status.');
    }
}
