<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer can ask for an order straight from an uploaded prescription
 * by picking a delivery address. The address's pincode decides who
 * handles it: the franchise serving that pincode (franchise_id), or the
 * admin when no franchise does (franchise_id stays null).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->foreignId('franchise_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
            $table->foreignId('address_id')->nullable()->after('franchise_id')->constrained()->nullOnDelete();
            $table->timestamp('order_requested_at')->nullable()->after('address_id');
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('address_id');
            $table->dropConstrainedForeignId('franchise_id');
            $table->dropColumn('order_requested_at');
        });
    }
};
