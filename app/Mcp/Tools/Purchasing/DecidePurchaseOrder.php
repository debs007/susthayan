<?php

namespace App\Mcp\Tools\Purchasing;

use App\Mcp\Tools\AdminTool;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Purchasing\PurchaseOrderService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Approves or rejects a purchase order that is pending approval.')]
class DecidePurchaseOrder extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'purchase_order_id' => $schema->integer()->required(),
            'decision' => $schema->string()->enum(['approve', 'reject'])->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $po = PurchaseOrder::findOrFail($request->get('purchase_order_id'));
        $service = app(PurchaseOrderService::class);

        $po = $request->get('decision') === 'approve' ? $service->approve($po, $admin) : $service->reject($po, $admin);

        return $this->json(['purchase_order_id' => $po->id, 'status' => $po->status->value]);
    }
}
