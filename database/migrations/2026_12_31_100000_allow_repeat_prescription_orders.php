<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One prescription, any number of orders. orders.prescription_id is
     * the full history; prescriptions.order_id stays as "the latest order"
     * (the customer app reads it).
     *
     * A customer's request is now its own flag instead of being read off
     * "requested and no order yet", so asking again after an order opens a
     * new request.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('prescription_id')->nullable()->after('address_id')->constrained()->nullOnDelete();
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->boolean('order_request_pending')->default(false)->after('order_requested_at')->index();
            $table->unsignedInteger('order_request_count')->default(0)->after('order_request_pending');
        });

        DB::table('prescriptions')->whereNotNull('order_id')->orderBy('id')->select('id', 'order_id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('orders')->where('id', $row->order_id)->update(['prescription_id' => $row->id]);
                }
            });

        DB::table('prescriptions')->whereNotNull('order_requested_at')->update(['order_request_count' => 1]);
        DB::table('prescriptions')->whereNotNull('order_requested_at')->whereNull('order_id')
            ->where('verification_status', '!=', 'rejected')
            ->update(['order_request_pending' => true]);
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropIndex(['order_request_pending']);
            $table->dropColumn(['order_request_pending', 'order_request_count']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prescription_id');
        });
    }
};
