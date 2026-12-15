<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How much stock this order line actually holds at its franchise.
     * Reservation is best-effort (an order can be assigned to a franchise
     * that is short), so this can be less than quantity. Releasing or
     * reassigning an order gives back exactly this amount, never more,
     * so it can't eat into other orders' reservations.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('reserved_quantity')->default(0)->after('quantity');
        });

        // Orders already assigned and not yet dispatched were reserved
        // before this column existed. Best available estimate is the full
        // line quantity; release is capped at what the batches actually
        // hold, so overestimating here can't push stock negative.
        DB::table('order_items')
            ->whereIn('order_id', function ($query) {
                $query->select('id')
                    ->from('orders')
                    ->whereNotNull('franchise_id')
                    ->where('order_type', 'product')
                    ->whereIn('status', ['confirmed', 'preparing', 'ready_for_dispatch']);
            })
            ->update(['reserved_quantity' => DB::raw('quantity')]);
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('reserved_quantity');
        });
    }
};
