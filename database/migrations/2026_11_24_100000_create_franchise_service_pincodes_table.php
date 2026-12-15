<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Delivery pincodes each franchise serves. Separate from
     * franchises.pincode, which is the store's own address. The unique
     * index on pincode is what makes auto-assignment unambiguous: one
     * pincode can only ever belong to one franchise.
     */
    public function up(): void
    {
        Schema::create('franchise_service_pincodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->string('pincode', 10)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('franchise_service_pincodes');
    }
};
