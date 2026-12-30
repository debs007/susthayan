<?php

namespace App\Mcp\Tools\Orders;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\StockService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RuntimeException;

#[IsReadOnly]
#[Description('Shows sellable stock (on hand minus reserved) for products - either an order\'s items, or a list of product ids - at one store or at every active store. Super franchises always show as fully stocked.')]
class CheckStock extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->integer()->description('Check this order\'s items.'),
            'product_ids' => $schema->array()->items($schema->integer())->description('Or these products (up to 50).'),
            'franchise_id' => $schema->integer()->description('One store. Leave out for every active store.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $stock = app(StockService::class);

        if ($orderId = $request->get('order_id')) {
            $needs = Order::with('items')->findOrFail($orderId)->items->mapWithKeys(fn ($i) => [$i->product_id => $i->quantity])->all();
        } else {
            $ids = array_slice(array_map('intval', (array) $request->get('product_ids', [])), 0, 50);
            if (! $ids) {
                throw new RuntimeException('Give order_id or product_ids.');
            }
            $needs = array_fill_keys($ids, null);
        }

        $products = Product::whereIn('id', array_keys($needs))->pluck('name', 'id');
        $stores = $request->get('franchise_id')
            ? Franchise::whereKey($request->get('franchise_id'))->get()
            : Franchise::where('status', 'active')->orderBy('name')->get();

        return $this->json([
            'stores' => $stores->map(fn (Franchise $store) => [
                'franchise_id' => $store->id,
                'store' => $store->name,
                'type' => $store->type,
                'items' => collect($needs)->map(function ($needed, $productId) use ($stock, $store, $products) {
                    $available = $stock->available($store->id, $productId);

                    return [
                        'product_id' => $productId,
                        'product' => $products[$productId] ?? "#{$productId}",
                        'available' => $available >= StockService::UNLIMITED ? 'unlimited' : $available,
                        'needed' => $needed,
                        'enough' => $needed === null ? null : $available >= $needed,
                    ];
                })->values(),
            ]),
        ]);
    }
}
