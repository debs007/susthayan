<?php

namespace App\Mcp\Tools\Orders;

use App\Mcp\Tools\AdminTool;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderStatusService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Moves an order to any status - forwards, backwards or skipping steps - like the order page. Stock is taken from the store once the order is out_for_delivery, delivered or picked_up, and goes back on the shelf if it is moved back or cancelled. Moving a pending_payment order forward confirms it. Cash on delivery is marked paid on delivery and unpaid again if that is undone. refunded only marks the order; it sends no money. Cancelling, refunding or moving an order backwards changes sales figures, so confirm that with the user first.')]
class ChangeOrderStatus extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'order_id' => $schema->integer()->required(),
            'status' => $schema->string()->enum(OrderStatusService::STATUSES)->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $order = Order::findOrFail($request->get('order_id'));
        $from = $order->status->value;
        $message = app(OrderStatusService::class)->change($order, (string) $request->get('status'));
        $order->refresh();

        return $this->json([
            'order_id' => $order->id,
            'from' => $from,
            'to' => $order->status->value,
            'message' => $message,
        ]);
    }
}
