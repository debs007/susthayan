<?php

namespace App\Mcp\Tools\Purchasing;

use App\Mcp\Tools\AdminTool;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Purchasing\GoodsReceiptService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Records goods received against an approved purchase order (a GRN): each line\'s batch, expiry, quantity received and damaged, and purchase rate. The good quantity becomes sellable stock at that PO\'s store.')]
class ReceivePurchaseOrderGoods extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'purchase_order_id' => $schema->integer()->required(),
            'received_date' => $schema->string()->description('YYYY-MM-DD, not in the future.')->required(),
            'items' => $schema->array()->items($schema->object([
                'product_id' => $schema->integer()->required(),
                'batch_no' => $schema->string()->required(),
                'expiry_date' => $schema->string()->required(),
                'received_qty' => $schema->integer()->required(),
                'damaged_qty' => $schema->integer(),
                'purchase_rate' => $schema->number()->required(),
                'mrp' => $schema->number(),
            ]))->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'purchase_order_id' => ['required', 'integer'],
            'received_date' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.batch_no' => ['required', 'string', 'max:100'],
            'items.*.expiry_date' => ['required', 'date', 'after:today'],
            'items.*.received_qty' => ['required', 'integer', 'min:1'],
            'items.*.damaged_qty' => ['nullable', 'integer', 'min:0', 'lte:items.*.received_qty'],
            'items.*.purchase_rate' => ['required', 'numeric', 'min:0'],
            'items.*.mrp' => ['nullable', 'numeric', 'min:0'],
        ]);

        $po = PurchaseOrder::findOrFail($data['purchase_order_id']);
        $grn = app(GoodsReceiptService::class)->receive($admin, $po, $data['items'], $data['received_date']);

        return $this->json([
            'goods_receipt_id' => $grn->id,
            'purchase_order_id' => $po->id,
            'purchase_order_status' => $po->fresh()->status->value,
            'lines' => count($data['items']),
        ]);
    }
}
