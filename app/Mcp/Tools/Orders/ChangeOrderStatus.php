<?php

namespace App\Mcp\Tools\Orders;

use App\Mcp\Tools\AdminTool;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\AdminOrderStatusService;
use App\Services\Orders\OrderFulfillmentService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Moves an order to its next status, with the same rules as the order page: confirmed (only from pending_payment), preparing, ready_for_dispatch, out_for_delivery, delivered, picked_up, or cancelled. Stock is deducted when it leaves the store, invoices are generated on delivery, cash-on-delivery is marked paid on delivery, and cancelling releases reserved stock.')]
class ChangeOrderStatus extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->integer()->required(),
            'status' => $schema->string()->enum(AdminOrderStatusService::STATUSES)->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $order = Order::findOrFail($request->get('order_id'));
        $from = $order->status->value;
        $message = app(AdminOrderStatusService::class)->change($order, (string) $request->get('status'));
        $order->refresh();

        return $this->json([
            'order_id' => $order->id,
            'from' => $from,
            'to' => $order->status->value,
            'message' => $message,
            'next_possible' => app(OrderFulfillmentService::class)->validNextStatuses($order),
        ]);
    }
}
