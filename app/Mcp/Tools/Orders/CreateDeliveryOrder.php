<?php

namespace App\Mcp\Tools\Orders;

use App\Mcp\Tools\AdminTool;
use App\Models\Address;
use App\Models\User;
use App\Services\Customers\CustomerService;
use App\Services\Orders\LinePricing;
use App\Services\Orders\ManualOrderService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Places a delivery order for a customer (a phone / WhatsApp order), exactly like Orders > Create order in the portal: priced at the default catalogue price, confirmed, routed to the store serving the delivery pincode (or the store given), stock reserved there. Give customer_id, or mobile (+ name if it\'s a new customer). Give address_id, or a new address. Any medicine can carry its own discount. Prescription medicines need a prescription_note. Confirm the items, address and payment with the user before placing.')]
class CreateDeliveryOrder extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'customer_id' => $schema->integer(),
            'mobile' => $schema->string()->description('Instead of customer_id - finds the customer, or creates one with "name".'),
            'name' => $schema->string()->description('New customer\'s name (only used when the mobile has no account).'),
            'address_id' => $schema->integer()->description('One of the customer\'s saved addresses.'),
            'address' => $schema->object([
                'label' => $schema->string(),
                'line1' => $schema->string()->required(),
                'line2' => $schema->string(),
                'city' => $schema->string()->required(),
                'state' => $schema->string()->required(),
                'pincode' => $schema->string()->required(),
            ])->description('A new address (saved to the customer).'),
            'items' => $schema->array()->items($schema->object([
                'product_id' => $schema->integer()->required(),
                'quantity' => $schema->integer()->required(),
                'discount_type' => $schema->string()->enum(LinePricing::DISCOUNT_TYPES)->description('Discount on this medicine: percent, or amount = rupees off the whole line.'),
                'discount_value' => $schema->number()->description('The percentage (0-100) or the rupees off the line. Only when the user asked for a discount.'),
            ]))->required(),
            'payment_mode' => $schema->string()->enum(ManualOrderService::PAYMENT_MODES)->description('cod = cash on delivery (marked paid on delivery); upi / card / netbanking / pos_cash = already paid.')->required(),
            'payment_reference' => $schema->string()->description('Transaction reference for a prepaid order.'),
            'franchise_id' => $schema->integer()->description('Store to fulfil it. Leave out to route by the delivery pincode.'),
            'prescription_note' => $schema->string()->description('Doctor / registration reference - required if any item needs a prescription.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.discount_type' => ['nullable', 'in:percent,amount'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'address.pincode' => ['nullable', 'digits:6'],
        ]);

        $customers = app(CustomerService::class);

        $order = DB::transaction(function () use ($request, $admin, $customers) {
            if ($id = $request->get('customer_id')) {
                $customer = User::findOrFail($id);
                $customers->ensureCustomerRole($customer);
            } elseif ($mobile = $request->get('mobile')) {
                [$customer] = $customers->findOrCreate($mobile, ['name' => $request->get('name')]);
            } else {
                throw new RuntimeException('Give customer_id or mobile.');
            }

            if ($addressId = $request->get('address_id')) {
                $address = Address::where('user_id', $customer->id)->find($addressId)
                    ?? throw new RuntimeException("Address #{$addressId} isn't one of {$customer->name}'s addresses.");
            } elseif ($new = $request->get('address')) {
                $address = $customers->addAddress($customer, $new);
            } elseif (! ($address = $customer->addresses()->orderByDesc('is_default')->first())) {
                throw new RuntimeException("{$customer->name} has no saved address - give one in \"address\".");
            }

            return app(ManualOrderService::class)->placeDeliveryOrder(
                customer: $customer,
                address: $address,
                items: $request->get('items'),
                paymentMode: (string) $request->get('payment_mode'),
                createdBy: $admin,
                franchiseId: $request->get('franchise_id') ? (int) $request->get('franchise_id') : null,
                paymentReference: $request->get('payment_reference'),
                prescriptionNote: $request->get('prescription_note'),
            );
        });

        return $this->json([
            'order_id' => $order->id,
            'status' => $order->status->value,
            'customer' => ['id' => $order->user_id, 'name' => $order->user?->name],
            'store' => $order->franchise?->name ?? 'none covers this pincode - assign it with assign_order_to_store',
            'delivery_to' => $order->address?->only(['line1', 'city', 'pincode']),
            'items' => $order->items->map(fn ($i) => ['product' => $i->product?->name, 'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'discount' => $i->discount_amount, 'line_total' => $i->total_price]),
            'discount' => $order->discount_amount,
            'total' => $order->total_amount,
            'payment' => $order->payments->first()?->only(['payment_mode', 'status']),
            'portal_url' => route('admin.orders.show', $order),
        ]);
    }
}
