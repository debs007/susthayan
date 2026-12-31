<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\NewOrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Services\Orders\FranchiseAssignmentService;
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;

/**
 * Both the webhook handler and the client-side post-checkout verify call
 * land here - Razorpay retries webhooks and a customer can trigger both
 * paths for the same payment, so every method here has to be safe to run
 * twice for the same payment.
 */
class PaymentConfirmationService
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly FranchiseAssignmentService $franchiseAssignment,
    ) {}

    public function markSuccessful(CustomerPayment $payment, ?string $gatewayPaymentId = null, ?string $method = null): void
    {
        if ($payment->status === PaymentStatus::Success) {
            return; // already processed - webhook retry or a second verify call
        }

        DB::transaction(function () use ($payment, $gatewayPaymentId, $method) {
            $payment->update([
                'status' => PaymentStatus::Success,
                'gateway_txn_id' => $gatewayPaymentId ?? $payment->gateway_txn_id,
                'payment_mode' => $method ?? $payment->payment_mode,
            ]);

            $this->confirmOrder($payment->order);
        });
    }

    /**
     * Confirm an order and hand it to its store - the part of a payment
     * succeeding that isn't about the payment itself. Also used directly
     * for cash-on-delivery orders, which are confirmed before any money
     * changes hands (the COD payment is marked successful on delivery -
     * see OrderFulfillmentService::transition()).
     */
    public function confirmOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order->update(['status' => OrderStatus::Confirmed, 'confirmed_at' => now()]);

            // A paid product order goes straight to the franchise serving
            // its delivery pincode (stock is reserved there as part of
            // that). No match leaves it unassigned for the admin, exactly
            // as before. Lab test / appointment / wallet-topup orders are
            // skipped inside autoAssign() - they never use a franchise
            // picked this way.
            $this->franchiseAssignment->autoAssign($order);

            // A wallet top-up is a real Order under the hood (same reason
            // lab test bookings and appointments are too) - this is the
            // one extra step specific to that order_type: the payment
            // succeeding is what actually credits the balance. Once only:
            // an order can be confirmed again after being moved back.
            if ($order->order_type === 'wallet_topup' && ! WalletTransaction::where('order_id', $order->id)->where('type', 'credit')->exists()) {
                $this->wallet->credit($order->user, (float) $order->total_amount, 'Wallet top-up', $order);
            }

            OrderStatusUpdated::dispatch($order);
            NewOrderPlaced::dispatch($order);
        });
    }

    public function markFailed(CustomerPayment $payment): void
    {
        if ($payment->status === PaymentStatus::Failed) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Failed]);
    }
}
