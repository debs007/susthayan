<?php

namespace App\Mcp\Tools\Catalog;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Adds or corrects a batch of the head office\'s own stock (batch number, expiry, quantity, purchase rate) - the same change a stock sheet upload makes. Quantity can\'t go below what\'s reserved for orders. Franchise stock can\'t be set this way: it changes through goods receipts (receive_purchase_order_goods) and sales. Every change is written to the audit log.')]
class SetHeadOfficeStock extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'product_id' => $schema->integer()->required(),
            'batch_no' => $schema->string()->required(),
            'quantity' => $schema->integer()->description('New quantity on hand for this batch.')->required(),
            'expiry_date' => $schema->string()->description('YYYY-MM-DD - required for a new batch.'),
            'purchase_rate' => $schema->number(),
            'stock_id' => $schema->integer()->description('An existing batch to edit (lets you change its batch_no). Otherwise the batch is found by product + batch_no, or created.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'batch_no' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
            'purchase_rate' => ['nullable', 'numeric', 'min:0'],
            'stock_id' => ['nullable', 'integer'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $headOffice = Franchise::headOfficeId();

        $batch = ! empty($data['stock_id'])
            ? Inventory::where('franchise_id', $headOffice)->findOrFail($data['stock_id'])
            : Inventory::where('franchise_id', $headOffice)->where('product_id', $product->id)->where('batch_no', $data['batch_no'])->first();

        if ($batch && (int) $batch->product_id !== $product->id) {
            throw new RuntimeException("Stock #{$batch->id} is a batch of another product.");
        }

        $before = $batch?->only(['batch_no', 'expiry_date', 'quantity', 'purchase_rate']);

        if (! $batch) {
            if (empty($data['expiry_date'])) {
                throw new RuntimeException('A new batch needs its expiry_date.');
            }

            $batch = new Inventory(['franchise_id' => $headOffice, 'product_id' => $product->id, 'reserved_quantity' => 0]);
        } elseif ($data['quantity'] < $batch->reserved_quantity) {
            throw new RuntimeException("{$batch->reserved_quantity} of batch {$batch->batch_no} is reserved for orders - quantity can't go below that.");
        }

        if ($batch->exists && $batch->batch_no !== $data['batch_no']
            && Inventory::where('franchise_id', $headOffice)->where('product_id', $product->id)->where('batch_no', $data['batch_no'])->exists()) {
            throw new RuntimeException("Batch {$data['batch_no']} already exists for this product.");
        }

        $batch->fill(array_filter([
            'batch_no' => $data['batch_no'],
            'quantity' => $data['quantity'],
            'expiry_date' => $data['expiry_date'] ?? null,
            'purchase_rate' => $data['purchase_rate'] ?? null,
        ], fn ($v) => $v !== null))->save();

        activity('stock-sheet')->causedBy($admin)->performedOn($batch)
            ->withProperties(['product_id' => $product->id, 'old' => $before, 'new' => $batch->only(['batch_no', 'expiry_date', 'quantity', 'purchase_rate']), 'via' => 'claude'])
            ->log("Head office batch {$batch->batch_no} ".($before ? 'updated' : 'added').' by Claude');

        return $this->json([
            'product' => $product->name,
            'stock_id' => $batch->id,
            'created' => $before === null,
            'was' => $before,
            'now' => $batch->fresh()->only(['batch_no', 'expiry_date', 'quantity', 'reserved_quantity', 'purchase_rate']),
        ]);
    }
}
