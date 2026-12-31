<?php

namespace App\Mcp\Tools\Orders;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\User;
use App\Services\Customers\CustomerService;
use App\Services\Orders\LinePricing;
use App\Services\Pos\PosSaleService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Rings up a walk-in (POS) sale at the head office counter, like Orders > POS / Walk-in: sold from the catalogue, paid at the counter, invoiced at once. Give the customer\'s mobile (an unknown number becomes a new customer with "name"), or leave it out for an anonymous walk-in. Any medicine can carry its own discount. Prescription medicines need a prescription_note.')]
class CreateWalkInSale extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->items($schema->object([
                'product_id' => $schema->integer()->required(),
                'quantity' => $schema->integer()->required(),
                'discount_type' => $schema->string()->enum(LinePricing::DISCOUNT_TYPES)->description('Discount on this medicine: percent, or amount = rupees off the whole line.'),
                'discount_value' => $schema->number()->description('The percentage (0-100) or the rupees off the line. Only when the user asked for a discount.'),
            ]))->required(),
            'payment_mode' => $schema->string()->enum(['cash', 'upi', 'card'])->required(),
            'mobile' => $schema->string()->description('Customer mobile - leave out for an anonymous sale.'),
            'name' => $schema->string()->description('New customer\'s name, when the mobile has no account.'),
            'walk_in_name' => $schema->string()->description('Name for the bill on an anonymous sale.'),
            'prescription_note' => $schema->string(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.discount_type' => ['nullable', 'in:percent,amount'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['required', 'in:cash,upi,card'],
        ]);

        $customers = app(CustomerService::class);

        [$order, $customer, $isNew] = DB::transaction(function () use ($request, $admin, $customers) {
            [$customer, $isNew] = $request->get('mobile')
                ? $customers->findOrCreate($request->get('mobile'), ['name' => $request->get('name')])
                : [null, false];

            $order = app(PosSaleService::class)->sell(
                staff: $admin,
                items: $request->get('items'),
                paymentMode: $request->get('payment_mode') === 'cash' ? 'pos_cash' : $request->get('payment_mode'),
                customerId: $customer?->id,
                walkInName: $customer ? null : $request->get('walk_in_name'),
                walkInPhone: null,
                prescriptionNote: $request->get('prescription_note'),
                franchiseId: Franchise::headOfficeId(),
            );

            return [$order, $customer, $isNew];
        });

        return $this->json([
            'order_id' => $order->id,
            'customer' => $customer ? ['id' => $customer->id, 'name' => $customer->name, 'new' => $isNew] : 'anonymous walk-in',
            'items' => $order->items->map(fn ($i) => ['product' => $i->product?->name, 'quantity' => $i->quantity, 'discount' => $i->discount_amount, 'line_total' => $i->total_price]),
            'discount' => $order->discount_amount,
            'total' => $order->total_amount,
            'portal_url' => route('admin.orders.show', $order),
        ]);
    }
}
