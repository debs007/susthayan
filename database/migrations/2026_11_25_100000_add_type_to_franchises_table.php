<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Three kinds of "store":
 *  - standard:    a normal franchise - real stock, raises purchase orders.
 *  - super:       a franchise whose shelves are treated as always full -
 *                 every catalogue product is available, nothing is
 *                 reserved or deducted, and it never raises purchase orders.
 *  - head_office: the admin's own stock. Exactly one, created here. It
 *                 buys from super suppliers, keeps real stock, and its
 *                 orders are never blocked by that stock (shortages are
 *                 shown, not enforced).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('franchises', function (Blueprint $table) {
            $table->string('type', 20)->default('standard')->after('slug')->index();
        });

        if (! DB::table('franchises')->where('type', 'head_office')->exists()) {
            $slug = DB::table('franchises')->where('slug', 'head-office')->exists() ? 'head-office-'.now()->timestamp : 'head-office';

            DB::table('franchises')->insert([
                'name' => 'Head Office',
                'slug' => $slug,
                'type' => 'head_office',
                'commission_percentage' => 0,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('franchises')->where('type', 'head_office')->delete();

        Schema::table('franchises', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn('type');
        });
    }
};
