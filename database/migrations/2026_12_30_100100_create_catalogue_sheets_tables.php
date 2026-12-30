<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogue sheets: CSVs of selected products (or their head office stock)
 * downloaded from Products & Pricing, edited, and uploaded back.
 *
 * catalogue_sheets remembers what each download contained (the row ids
 * live in a file - a sheet can hold most of the catalogue), so an upload
 * in "remove rows I deleted" mode knows exactly which rows were taken out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalogue_sheets', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 20)->unique();         // printed on every row, e.g. PS-7KQ2M9XA
            $table->string('type', 10);                  // products | stock
            $table->unsignedInteger('row_count')->default(0);
            $table->string('ids_path');                  // one exported row id per line
            $table->json('filters')->nullable();         // what was selected, for the history list
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('catalogue_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('catalogue_sheet_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 10);                  // products | stock
            $table->string('mode', 10);                  // upsert | add | sync
            $table->boolean('purge_removed')->default(false);
            $table->string('original_filename');
            $table->string('stored_path');
            $table->string('status', 12)->default('pending'); // pending | processing | completed | failed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('processed_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('unchanged_count')->default(0);
            $table->unsignedInteger('removed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('row_errors')->nullable();      // first few hundred problems, row by row
            $table->text('error_message')->nullable();   // why the whole upload failed
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        // Catalogue filters and the upload's duplicate-name check run
        // against a large products table.
        Schema::table('products', function (Blueprint $table) {
            $table->index('manufacturer');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['manufacturer']);
            $table->dropIndex(['name']);
        });

        Schema::dropIfExists('catalogue_uploads');
        Schema::dropIfExists('catalogue_sheets');
    }
};
