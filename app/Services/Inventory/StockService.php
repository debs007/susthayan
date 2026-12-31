<?php

namespace App\Services\Inventory;

use App\Exceptions\InsufficientStockException;
use App\Models\Franchise;
use App\Models\GoodsReceiptItem;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemBatch;
use Illuminate\Support\Facades\DB;

/**
 * The one place that touches inventory quantities, so FEFO ordering and the
 * quantity/reserved_quantity split stay consistent everywhere they're used
 * (Customer Orders today, POS and Purchase Returns later).
 *
 * Lifecycle: available() for soft checks -> reserve() on payment success
 * (holds stock without picking a batch yet) -> deductFefo() at actual
 * fulfillment (picks batches for real and creates the OrderItemBatch
 * trail) -> release() if a reserved order is cancelled/refunded before
 * fulfillment, or returnForOrder() if it's called back after.
 *
 * What stock means depends on the store's type (Franchise::TYPE_*):
 *  - standard:    all of the above, strictly - a shortfall at dispatch
 *                 blocks it.
 *  - super:       shelves are always full. available() reports UNLIMITED,
 *                 nothing is reserved, nothing is deducted.
 *  - head_office: real stock, reserved and deducted like a franchise, but
 *                 a shortfall never blocks - it ships what it has and the
 *                 rest is simply not taken from stock (stock can't go
 *                 negative).
 */
class StockService
{
    /** What available() reports for a super franchise - "always in stock". */
    public const int UNLIMITED = 99999;

    /** @var array<int, string> franchise id => type, looked up once per franchise */
    private array $types = [];

    private function typeOf(int $franchiseId): string
    {
        return $this->types[$franchiseId] ??= (string) (Franchise::whereKey($franchiseId)->value('type') ?? Franchise::TYPE_STANDARD);
    }

    /** Super franchises: every catalogue product is always in stock. */
    public function isUnlimited(int $franchiseId): bool
    {
        return $this->typeOf($franchiseId) === Franchise::TYPE_SUPER;
    }

    /** Only standard franchises are held to their stock; super and head office orders are never blocked by it. */
    public function isStockLimited(int $franchiseId): bool
    {
        return $this->typeOf($franchiseId) === Franchise::TYPE_STANDARD;
    }

    /** Physically present minus already-reserved, summed across every batch (UNLIMITED for a super franchise). */
    public function available(int $franchiseId, int $productId): int
    {
        if ($this->isUnlimited($franchiseId)) {
            return self::UNLIMITED;
        }

        return (int) Inventory::where('franchise_id', $franchiseId)
            ->where('product_id', $productId)
            ->selectRaw('COALESCE(SUM(quantity - reserved_quantity), 0) as total')
            ->value('total');
    }

    /**
     * Inventory IN. Matching the SRS rule verbatim - only a GRN increases
     * stock. $sellableQty is deliberately separate from $item->received_qty -
     * a line with damaged_qty > 0 should only add the good portion to
     * inventory, so the caller (GoodsReceiptService) does that subtraction
     * and passes the result here rather than this method assuming the two
     * are always equal. Same batch_no arriving again for the same product/
     * franchise (a genuine restock of an identical batch, not just a
     * coincidence - batch numbers are supplier-assigned and can repeat
     * across shipments) tops up that row rather than creating a duplicate;
     * the unique (franchise_id, product_id, batch_no) constraint is what
     * makes that distinction meaningful.
     */
    public function receiveFromGrn(int $franchiseId, GoodsReceiptItem $item, int $sellableQty): Inventory
    {
        return DB::transaction(function () use ($franchiseId, $item, $sellableQty) {
            $inventory = Inventory::where('franchise_id', $franchiseId)
                ->where('product_id', $item->product_id)
                ->where('batch_no', $item->batch_no)
                ->lockForUpdate()
                ->first();

            if ($inventory) {
                // Same batch, same expiry expected - a mismatch here means
                // either a data-entry error or two genuinely different
                // batches sharing a number, which needs a human to sort out
                // rather than silently overwriting the recorded expiry.
                if (! $inventory->expiry_date->equalTo($item->expiry_date)) {
                    throw new \RuntimeException(
                        "Batch {$item->batch_no} already exists for this product with a different expiry date - check for a data entry error before receiving."
                    );
                }

                $inventory->increment('quantity', $sellableQty);
                $inventory->update(['purchase_rate' => $item->purchase_rate]);

                return $inventory->fresh();
            }

            return Inventory::create([
                'franchise_id' => $franchiseId,
                'product_id' => $item->product_id,
                'goods_receipt_item_id' => $item->id,
                'batch_no' => $item->batch_no,
                'expiry_date' => $item->expiry_date,
                'quantity' => $sellableQty,
                'reserved_quantity' => 0,
                'purchase_rate' => $item->purchase_rate,
            ]);
        });
    }

    /**
     * Reserve every item on an order. All-or-nothing: if any line can't be
     * covered, nothing is reserved and InsufficientStockException is thrown.
     */
    public function reserveForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $reserved = $this->reserveQuantity($order->franchise_id, $item->product_id, $item->quantity);

                // Recorded per line so a later release (cancel, refund,
                // reassignment) gives back exactly what this order holds.
                if ($reserved > 0) {
                    $item->increment('reserved_quantity', $reserved);
                }
            }
        });
    }

    /** Give back a reservation without ever having deducted physical stock (cancel/expire before fulfillment). */
    public function releaseForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $this->releaseItemReservation($order->franchise_id, $item);
            }
        });
    }

    /** Same as releaseForOrder but for a single line - used by partial refunds. */
    public function releaseForItem(int $franchiseId, OrderItem $item): void
    {
        DB::transaction(fn () => $this->releaseItemReservation($franchiseId, $item));
    }

    /** Gives back only what this line actually reserved, then clears it. */
    private function releaseItemReservation(int $franchiseId, OrderItem $item): void
    {
        if ($item->reserved_quantity > 0) {
            $this->releaseQuantity($franchiseId, $item->product_id, $item->reserved_quantity);
            $item->update(['reserved_quantity' => 0]);
        }
    }

    /**
     * The real deduction at delivery/pickup. Picks FEFO batches, records
     * exactly which batch(es) and how much in order_item_batches, and moves
     * both quantity and reserved_quantity down together.
     */
    public function fulfillOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $this->deductFefo($order->franchise_id, $item);
            }
        });
    }

    /**
     * Undoes fulfillOrder(): puts every unit back into the exact batch it
     * was taken from and clears the trail, for an order moved back from
     * shipped or cancelled after it left. Only returns what was really
     * deducted - nothing for a super franchise, or for the part of a head
     * office order that shipped without stock.
     *
     * @return int units put back
     */
    public function returnForOrder(Order $order): int
    {
        return DB::transaction(function () use ($order) {
            $returned = 0;

            foreach ($order->items as $item) {
                foreach ($item->batches()->lockForUpdate()->get() as $taken) {
                    Inventory::whereKey($taken->inventory_id)->lockForUpdate()->first()?->increment('quantity', $taken->quantity);
                    $returned += $taken->quantity;
                    $taken->delete();
                }

                if ($item->inventory_id !== null) {
                    $item->update(['inventory_id' => null]);
                }
            }

            return $returned;
        });
    }

    /**
     * Best-effort: reserves whatever quantity is actually available and
     * leaves the rest unreserved rather than throwing. An order can now
     * be assigned to a franchise that doesn't fully stock every item
     * (see Admin\OrderController::assign()), so a shortfall here is
     * expected and normal, not an error to unwind the whole assignment
     * over - the franchise's own order view is what surfaces it.
     */
    private function reserveQuantity(int $franchiseId, int $productId, int $quantity): int
    {
        // Nothing to hold back on shelves that never run out.
        if ($this->isUnlimited($franchiseId)) {
            return 0;
        }

        $batches = Inventory::fefoFor($franchiseId, $productId)->lockForUpdate()->get();

        // Never reserve past what the store has free in aggregate. A
        // reservation isn't pinned to a batch, so after a shipment one batch
        // can briefly hold more reserved than it has on hand while another
        // looks fully free - per-batch numbers alone would over-reserve.
        $free = (int) Inventory::where('franchise_id', $franchiseId)
            ->where('product_id', $productId)
            ->selectRaw('COALESCE(SUM(quantity), 0) - COALESCE(SUM(reserved_quantity), 0) as free')
            ->value('free');

        $wanted = min($quantity, max($free, 0));
        $remaining = $wanted;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($batch->available_quantity, $remaining);
            if ($take > 0) {
                $batch->increment('reserved_quantity', $take);
                $remaining -= $take;
            }
        }

        return $wanted - $remaining;
    }

    private function releaseQuantity(int $franchiseId, int $productId, int $quantity): void
    {
        // Release order doesn't need to match the original reservation's
        // specific batches - only the aggregate reserved_quantity matters
        // until fulfillment actually commits to particular batches.
        $batches = Inventory::where('franchise_id', $franchiseId)
            ->where('product_id', $productId)
            ->where('reserved_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->lockForUpdate()
            ->get();

        $remaining = $quantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $release = min($batch->reserved_quantity, $remaining);
            $batch->decrement('reserved_quantity', $release);
            $remaining -= $release;
        }
    }

    private function deductFefo(int $franchiseId, OrderItem $item): void
    {
        // Super franchise: stock is never counted, so nothing leaves it.
        if ($this->isUnlimited($franchiseId)) {
            $this->releaseItemReservation($franchiseId, $item);

            return;
        }

        $batches = Inventory::where('franchise_id', $franchiseId)
            ->where('product_id', $item->product_id)
            ->where('quantity', '>', 0)
            ->orderBy('expiry_date')
            ->lockForUpdate()
            ->get();

        $remaining = $item->quantity;
        $primaryInventoryId = null;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = min($batch->quantity, $remaining);
            if ($take <= 0) {
                continue;
            }

            $batch->decrement('quantity', $take);

            OrderItemBatch::create([
                'order_item_id' => $item->id,
                'inventory_id' => $batch->id,
                'quantity' => $take,
            ]);

            $primaryInventoryId ??= $batch->id;
            $remaining -= $take;
        }

        // Only a standard franchise is blocked by a shortfall. The head
        // office ships regardless - it takes what it has from stock and
        // the rest isn't deducted (stock never goes negative).
        if ($remaining > 0 && $this->isStockLimited($franchiseId)) {
            throw new InsufficientStockException($item->product_id, $item->quantity, $item->quantity - $remaining);
        }

        // Stock has physically left, so this line's reservation is done.
        // Releasing exactly what it held (rather than decrementing the
        // batches it happened to ship from) keeps other orders'
        // reservations intact - including for POS sales, which never
        // reserved anything.
        $this->releaseItemReservation($franchiseId, $item);

        $item->update(['inventory_id' => $primaryInventoryId]);
    }
}
