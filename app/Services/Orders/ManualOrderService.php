<?php

namespace App\Services\Orders;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\CustomerPayment;
use App\Models\Franchise;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Invoicing\InvoiceService;
use App\Services\Payment\PaymentConfirmationService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Delivery orders the admin takes over the phone or WhatsApp. They go
 * through the same path as an app order once placed: confirmed, handed
 * to the franchise serving the delivery pincode (or the store the admin
 * picks), stock reserved there, then prepared / dispatched / delivered
 * by that store as usual.
 *
 * Payment is either cash on delivery (collected at the door - the COD
 * payment is marked successful when the order is delivered) or already
 * paid (UPI / card / bank transfer / cash taken before dispatch).
 */
class ManualOrderService
{
    public const PAYMENT_MODES = ['cod', 'upi', 'card', 'netbanking', 'pos_cash'];

    public function __construct(
        private readonly PaymentConfirmationService $confirmation,
        private readonly FranchiseAssignmentService $assignment,
        private readonly InvoiceService $invoices,
    ) {}

    /**
     * @param  array<int, array{product_id: int, quantity: int, discount_type?: ?string, discount_value?: mixed}>  $items  discount on that medicine: 'percent' or 'amount' (rupees off the line)
     * @param  ?int  $franchiseId  null = by delivery pincode (unassigned if no store covers it)
     */
    public function placeDeliveryOrder(
        User $customer,
        Address $address,
        array $items,
        string $paymentMode,
        User $createdBy,
        ?int $franchiseId = null,
        ?string $paymentReference = null,
        ?string $prescriptionNote = null,
    ): Order {
        if ($items === []) {
            throw new RuntimeException('Add at least one product to the order.');
        }

        if ((int) $address->user_id !== (int) $customer->id) {
            throw new RuntimeException("That address doesn't belong to this customer.");
        }

        if (! in_array($paymentMode, self::PAYMENT_MODES, true)) {
            throw new RuntimeException('Unknown payment mode.');
        }

        if ($franchiseId !== null && ! Franchise::whereKey($franchiseId)->exists()) {
            throw new RuntimeException('That store does not exist.');
        }

        $items = LinePricing::combine($items);

        return DB::transaction(function () use ($customer, $address, $items, $paymentMode, $createdBy, $franchiseId, $paymentReference, $prescriptionNote) {
            $order = Order::create([
                'order_type' => 'product',
                'user_id' => $customer->id,
                'created_by' => $createdBy->id,
                'franchise_id' => null,
                'address_id' => $address->id,
                'fulfillment_type' => FulfillmentType::Delivery,
                'status' => OrderStatus::PendingPayment,
                'requires_prescription' => false,
            ]);

            $subtotal = 0.0;
            $discount = 0.0;
            $tax = 0.0;
            $requiresRx = false;

            foreach ($items as $item) {
                if ($item['quantity'] < 1) {
                    throw new RuntimeException('Quantities must be at least 1.');
                }

                $product = Product::with('prices')->find($item['product_id']);

                if (! $product) {
                    throw new RuntimeException("Product #{$item['product_id']} doesn't exist.");
                }

                if (! $product->is_active) {
                    throw new RuntimeException("{$product->name} has been removed from the catalogue.");
                }

                $price = $product->priceFor(null);

                if (! $price) {
                    throw new RuntimeException("{$product->name} has no price set.");
                }

                $line = LinePricing::price(
                    (float) $price->selling_price,
                    $item['quantity'],
                    (float) $price->tax_percentage,
                    $item['discount_type'],
                    $item['discount_value'],
                    $product->name,
                );

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $price->selling_price,
                    'discount_percentage' => $line['discount_percentage'],
                    'discount_amount' => $line['discount'],
                    'tax_percentage' => $price->tax_percentage,
                    'total_price' => $line['total'],
                ]);

                $subtotal += $line['gross'];
                $discount += $line['discount'];
                $tax += $line['tax'];
                $requiresRx = $requiresRx || $product->prescription_required;
            }

            if ($requiresRx && blank($prescriptionNote)) {
                throw new RuntimeException('This order has prescription medicines - add a prescription note (doctor / registration reference).');
            }

            $order->update([
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $subtotal - $discount + $tax,
                'requires_prescription' => $requiresRx,
                'prescription_note' => $requiresRx ? $prescriptionNote : null,
            ]);

            if ($paymentMode === 'cod') {
                CustomerPayment::create([
                    'order_id' => $order->id,
                    'amount' => $order->total_amount,
                    'payment_mode' => 'cod',
                    'gateway' => 'cod',
                    'status' => PaymentStatus::Pending,
                ]);

                $this->confirmation->confirmOrder($order->fresh());
            } else {
                $payment = CustomerPayment::create([
                    'order_id' => $order->id,
                    'amount' => $order->total_amount,
                    'payment_mode' => $paymentMode,
                    'gateway' => 'admin_manual_order',
                    'gateway_txn_id' => $paymentReference ?: null,
                    'status' => PaymentStatus::Initiated,
                ]);

                $this->confirmation->markSuccessful($payment, $paymentReference ?: null, $paymentMode);
            }

            // Confirming auto-assigns by pincode. A store picked by the
            // admin wins; assign() moves any reservation across.
            if ($franchiseId !== null && (int) $order->fresh()->franchise_id !== $franchiseId) {
                $this->assignment->assign($order->fresh(), $franchiseId);
            }

            $this->invoices->generateFor($order->fresh());

            return $order->fresh(['items.product', 'franchise', 'address', 'payments']);
        });
    }
}
