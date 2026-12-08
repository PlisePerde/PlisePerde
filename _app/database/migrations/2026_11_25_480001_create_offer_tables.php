<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Upsell / cross-sell offers (docs/04-database/schema/marketing.md §3, docs/03-domain/campaigns.md KMP-40…45): a trigger
 * product or category, the offered product, a placement, and one aggregated stats row per day (no raw impression rows).
 * The offer-specific discount (discount_bp) is stored by the schema but not applied yet: nothing in the storefront promises it.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('offers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_offers_public_id');
            $table->string('kind', 32);
            $table->string('placement', 32);
            $table->unsignedBigInteger('trigger_product_id')->nullable();
            $table->unsignedBigInteger('trigger_category_id')->nullable();
            $table->unsignedBigInteger('offer_product_id');
            $table->unsignedInteger('discount_bp')->nullable();
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->datetimes();

            $table->index(['placement', 'is_active'], 'ix_offers_placement_active');
            $table->foreign('trigger_product_id', 'fk_offers_trigger_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('trigger_category_id', 'fk_offers_trigger_category')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('offer_product_id', 'fk_offers_offer_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('zone_id', 'fk_offers_zone')->references('id')->on('zones')->nullOnDelete();
        }, [
            'ck_offers_kind' => "kind in ('cross_sell', 'upsell')",
            'ck_offers_placement' => "placement in ('product_page', 'cart', 'checkout', 'thank_you')",
            'ck_offers_trigger' => 'trigger_product_id is not null or trigger_category_id is not null',
        ]);

        CheckedTable::create('offer_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('offer_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('title', 150);
            $table->text('body')->nullable();

            $table->unique(['offer_id', 'locale'], 'uq_offer_translations');
            $table->foreign('offer_id', 'fk_offer_translations_offer')->references('id')->on('offers')->cascadeOnDelete();
        });

        CheckedTable::create('offer_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('offer_id');
            $table->date('stat_date');
            $table->string('currency_code', 3)->default('TRY');
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('add_to_carts')->default(0);
            $table->unsignedInteger('orders')->default(0);
            $table->bigInteger('revenue_minor')->default(0);

            $table->unique(['offer_id', 'stat_date', 'currency_code'], 'uq_offer_daily_stats');
            $table->foreign('offer_id', 'fk_offer_stats_offer')->references('id')->on('offers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_daily_stats');
        Schema::dropIfExists('offer_translations');
        Schema::dropIfExists('offers');
    }
};
