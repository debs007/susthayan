<?php

namespace App\Mcp\Tools\Catalog;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use RuntimeException;

#[IsIdempotent]
#[Description('Sets a product\'s price: the default price for every store (leave franchise_id out), or one franchise\'s override. Selling price can\'t exceed MRP. Same as the price form on the product page.')]
class SetProductPrice extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()->required(),
            'franchise_id' => $schema->integer()->description('Only for a store-specific price.'),
            'mrp' => $schema->number()->required(),
            'selling_price' => $schema->number()->required(),
            'tax_percentage' => $schema->number()->description('GST %, e.g. 5, 12, 18.')->required(),
            'effective_from' => $schema->string()->description('YYYY-MM-DD, default today.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'franchise_id' => ['nullable', 'integer'],
            'mrp' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0', 'lte:mrp'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'effective_from' => ['nullable', 'date'],
        ], ['selling_price.lte' => 'The selling price can\'t be above the MRP.']);

        $product = Product::findOrFail($data['product_id']);

        if (! empty($data['franchise_id']) && ! Franchise::whereKey($data['franchise_id'])->exists()) {
            throw new RuntimeException("Franchise #{$data['franchise_id']} doesn't exist.");
        }

        $before = ProductPrice::where('product_id', $product->id)->where('franchise_id', $data['franchise_id'] ?? null)->first();

        $price = ProductPrice::updateOrCreate(
            ['product_id' => $product->id, 'franchise_id' => $data['franchise_id'] ?? null],
            [
                'mrp' => $data['mrp'],
                'selling_price' => $data['selling_price'],
                'tax_percentage' => $data['tax_percentage'],
                'effective_from' => $data['effective_from'] ?? today()->toDateString(),
            ]
        );

        activity('claude')->causedBy($admin)->performedOn($product)
            ->withProperties(['old' => $before?->only(['mrp', 'selling_price', 'tax_percentage']), 'new' => $price->only(['mrp', 'selling_price', 'tax_percentage']), 'franchise_id' => $data['franchise_id'] ?? null])
            ->log('Price set by Claude');

        return $this->json([
            'product' => $product->name,
            'scope' => empty($data['franchise_id']) ? 'default price, all stores' : 'franchise #'.$data['franchise_id'],
            'was' => $before?->only(['mrp', 'selling_price', 'tax_percentage']),
            'now' => $price->only(['mrp', 'selling_price', 'tax_percentage', 'effective_from']),
        ]);
    }
}
