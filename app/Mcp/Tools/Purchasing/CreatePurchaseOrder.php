<?php

namespace App\Mcp\Tools\Purchasing;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Purchasing\PurchaseOrderService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Raises a purchase order with a supplier, awaiting approval. By default for the head office (which buys from super suppliers only); give franchise_id to raise one for a franchise (regular suppliers). Super franchises never restock.')]
class CreatePurchaseOrder extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'supplier_id' => $schema->integer()->required(),
            'franchise_id' => $schema->integer()->description('Leave out for the head office.'),
            'items' => $schema->array()->items($schema->object([
                'product_id' => $schema->integer()->required(),
                'ordered_qty' => $schema->integer()->required(),
                'expected_rate' => $schema->number()->required(),
            ]))->required(),
            'expected_date' => $schema->string()->description('YYYY-MM-DD'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'franchise_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.ordered_qty' => ['required', 'integer', 'min:1'],
            'items.*.expected_rate' => ['required', 'numeric', 'min:0'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $store = ! empty($data['franchise_id']) ? Franchise::findOrFail($data['franchise_id']) : Franchise::headOffice();
        $supplier = Supplier::findOrFail($data['supplier_id']);

        if ($store->isSuper()) {
            throw new RuntimeException("{$store->name} is a super franchise - it's always stocked and doesn't raise purchase orders.");
        }

        if (! $supplier->is_active || (bool) $supplier->is_super !== $store->isHeadOffice()) {
            throw new RuntimeException($store->isHeadOffice()
                ? "{$supplier->name} isn't an active super supplier - the head office only buys from super suppliers."
                : "{$supplier->name} isn't an active regular supplier - franchises buy from regular suppliers.");
        }

        $po = app(PurchaseOrderService::class)->create($admin, $store->id, $supplier->id, $data['items'], $data['expected_date'] ?? null);

        return $this->json([
            'purchase_order_id' => $po->id,
            'store' => $store->name,
            'supplier' => $supplier->name,
            'status' => $po->status->value,
            'total' => $po->fresh()->total_amount,
        ]);
    }
}
