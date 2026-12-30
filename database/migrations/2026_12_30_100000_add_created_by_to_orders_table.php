<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who rang up / created an order on the customer's behalf - the staff
 * member at a POS counter, or the admin creating a phone/WhatsApp order.
 * Null for orders customers place themselves in the app or on the site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->index(['fulfillment_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['fulfillment_type', 'created_at']);
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
