<?php

namespace App\Services\Orders;

use App\Models\Franchise;
use App\Models\FranchiseServicePincode;
use App\Models\Order;
use App\Services\Inventory\StockService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The one place an order's franchise is set or changed.
 *
 * Auto-assignment: once a product order is confirmed, it goes to the
 * active franchise that serves its delivery pincode. Orders with no
 * address, a pincode nobody serves, or an inactive franchise stay
 * unassigned for the admin to pick manually, same as before.
 *
 * Reassignment: admin can move an order to another franchise until it
 * reaches ready_for_dispatch. The old franchise's reservation is given
 * back first, then stock is reserved at the new one.
 */
class FranchiseAssignmentService
{
    /** Statuses where the franchise can still be changed - nothing has been packed for dispatch yet. */
    public const array REASSIGNABLE_STATUSES = ['confirmed', 'preparing'];

    public function __construct(private readonly StockService $stock) {}

    public function franchiseForPincode(?string $pincode): ?Franchise
    {
        $pincode = trim((string) $pincode);

        if ($pincode === '') {
            return null;
        }

        return FranchiseServicePincode::where('pincode', $pincode)
            ->whereHas('franchise', fn ($q) => $q->where('status', 'active'))
            ->first()
            ?->franchise;
    }

    /** Returns the franchise it assigned to, or null if the order was left for manual assignment. */
    public function autoAssign(Order $order): ?Franchise
    {
        if ($order->order_type !== 'product' || $order->franchise_id !== null || ! $order->address_id) {
            return null;
        }

        $franchise = $this->franchiseForPincode($order->address?->pincode);

        if (! $franchise) {
            return null;
        }

        $this->assign($order, $franchise->id);

        return $franchise;
    }

    /**
     * First-time assignment or reassignment.
     *
     * @throws RuntimeException if the order can no longer be moved
     */
    public function assign(Order $order, int $franchiseId): void
    {
        DB::transaction(function () use ($order, $franchiseId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load('items');

            if ($order->order_type !== 'product') {
                throw new RuntimeException('Only product orders are fulfilled by a franchise.');
            }

            if ($order->franchise_id !== null && (int) $order->franchise_id === $franchiseId) {
                return;
            }

            if ($order->franchise_id !== null) {
                if (! in_array($order->status->value, self::REASSIGNABLE_STATUSES, true)) {
                    throw new RuntimeException("This order is \"{$order->status->value}\" - it can only be moved to another franchise before it's ready for dispatch.");
                }

                $this->stock->releaseForOrder($order);
            }

            $order->update(['franchise_id' => $franchiseId]);

            // Best-effort - reserves what the new franchise actually has
            // and leaves any shortfall unreserved, so a short franchise is
            // never a reason to block the assignment.
            $this->stock->reserveForOrder($order->fresh('items'));
        });

        $order->refresh();
    }
}
