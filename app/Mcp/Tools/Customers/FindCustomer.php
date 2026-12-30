<?php

namespace App\Mcp\Tools\Customers;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Services\Customers\CustomerService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Finds a customer account by mobile number (any format: +91 98300 12345, 09830012345 ...) and returns their details, saved addresses and recent orders. Use before creating a customer or an order.')]
class FindCustomer extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return ['mobile' => $schema->string()->description('Mobile number.')->required()];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $customers = app(CustomerService::class);
        $mobile = CustomerService::normalizeMobile($request->get('mobile'));

        if (! $mobile) {
            return Response::error('That isn\'t a valid 10-digit Indian mobile number.');
        }

        $user = User::with(['addresses', 'roles'])->where('mobile', $mobile)->first();

        if (! $user) {
            return $this->json(['found' => false, 'mobile' => $mobile, 'next' => 'No account - create one with create_customer (or directly in create_delivery_order / create_walk_in_sale).']);
        }

        return $this->json([
            'found' => true,
            'customer' => $customers->summary($user) + [
                'is_active' => $user->is_active,
                'roles' => $user->roles->pluck('name')->unique()->values(),
                'addresses' => $user->addresses->map->only(['id', 'label', 'line1', 'line2', 'city', 'state', 'pincode', 'is_default']),
                'recent_orders' => $user->orders()->latest()->limit(5)->get(['id', 'status', 'fulfillment_type', 'total_amount', 'created_at'])
                    ->map(fn ($o) => ['id' => $o->id, 'status' => $o->status->value, 'type' => $o->fulfillment_type?->value, 'total' => $o->total_amount, 'placed' => $o->created_at?->toDateTimeString()]),
            ],
        ]);
    }
}
