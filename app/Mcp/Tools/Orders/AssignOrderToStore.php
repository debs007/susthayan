<?php

namespace App\Mcp\Tools\Orders;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\FranchiseAssignmentService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Assigns a product order to a store (franchise or head office), or moves it to another store before it\'s ready for dispatch. Stock reserved at the old store is released and reserved at the new one. Use check_stock first to see who has the items.')]
class AssignOrderToStore extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->integer()->required(),
            'franchise_id' => $schema->integer()->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $order = Order::findOrFail($request->get('order_id'));
        $store = Franchise::findOrFail($request->get('franchise_id'));

        if ($store->status !== 'active') {
            throw new RuntimeException("{$store->name} isn't active.");
        }

        $previous = $order->franchise?->name;
        app(FranchiseAssignmentService::class)->assign($order, $store->id);

        return $this->json([
            'order_id' => $order->id,
            'from_store' => $previous,
            'to_store' => $store->name,
            'reserved' => $order->fresh('items.product')->items->map(fn ($i) => ['product' => $i->product?->name, 'quantity' => $i->quantity, 'reserved' => $i->reserved_quantity]),
        ]);
    }
}
