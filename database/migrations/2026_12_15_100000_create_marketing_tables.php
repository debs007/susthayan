<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing: connections to Google (Search Console, Analytics, Ads) and
 * Meta (Facebook/Instagram ads), the ad campaigns launched from admin,
 * and which campaign brought in each website order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_connections', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->unique(); // google | meta
            // App keys and OAuth tokens - encrypted at rest (APP_KEY).
            $table->text('credentials')->nullable();
            $table->text('tokens')->nullable();
            // Chosen accounts, verification codes, compliance confirmations.
            $table->json('settings')->nullable();
            $table->string('account_name')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('ad_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 10); // meta | google
            $table->string('name');
            $table->string('status', 20)->default('draft'); // draft | paused | active | failed | removed
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('landing_url', 1000);
            $table->string('utm_campaign', 60)->unique();
            $table->json('areas')->nullable();       // what admin picked: pincodes / cities
            $table->json('geo_targets')->nullable(); // what the platform matched them to
            $table->decimal('daily_budget', 10, 2);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            // Meta creative
            $table->string('headline')->nullable();
            $table->text('primary_text')->nullable();
            $table->string('description')->nullable();
            $table->string('image_path')->nullable();
            // Google responsive search ad
            $table->json('headlines')->nullable();
            $table->json('descriptions')->nullable();
            $table->json('keywords')->nullable();
            // Remote ids (campaign / ad set / ad / budget ...)
            $table->json('remote')->nullable();
            $table->decimal('spend', 12, 2)->default(0);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamp('stats_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('launched_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Last-click attribution for website orders (from ?utm_* on the landing link).
        Schema::table('orders', function (Blueprint $table) {
            $table->string('utm_source', 60)->nullable()->after('order_type');
            $table->string('utm_medium', 60)->nullable()->after('utm_source');
            $table->string('utm_campaign', 120)->nullable()->after('utm_medium')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['utm_campaign']);
            $table->dropColumn(['utm_source', 'utm_medium', 'utm_campaign']);
        });
        Schema::dropIfExists('ad_campaigns');
        Schema::dropIfExists('marketing_connections');
    }
};
