<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Integrity the first migrations left out (additive, no data is changed):
 * - slugs: one slug per page and language, one per post and language (like products and categories);
 * - quote_items.variant_id points at a real variant;
 * - material_shortages.order_item_id belongs to the same order (composite key, SCO-11);
 * - cash_on_delivery_refusals.stock_returned_by_user_id points at a real user.
 * A foreign key fails to attach while an orphan row exists; the migration then stops and nothing is half-applied by the data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slugs', function (Blueprint $table): void {
            $table->unique(['page_id', 'locale'], 'uq_slugs_page_locale');
            $table->unique(['post_id', 'locale'], 'uq_slugs_post_locale');
        });

        Schema::table('quote_items', function (Blueprint $table): void {
            $table->foreign('variant_id', 'fk_quote_items_variant')->references('id')->on('product_variants')->restrictOnDelete();
        });

        Schema::table('material_shortages', function (Blueprint $table): void {
            $table->foreign(['order_id', 'order_item_id'], 'fk_material_shortages_order_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
        });

        Schema::table('cash_on_delivery_refusals', function (Blueprint $table): void {
            $table->foreign('stock_returned_by_user_id', 'fk_cod_refusals_stock_returned_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_on_delivery_refusals', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['stock_returned_by_user_id'] : 'fk_cod_refusals_stock_returned_by'));
        Schema::table('material_shortages', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['order_id', 'order_item_id'] : 'fk_material_shortages_order_item'));
        // The quote tables (ADR-0713) come back from their own migration without this key; there is nothing to drop then.
        if (DB::getDriverName() === 'sqlite' || in_array('fk_quote_items_variant', array_column(Schema::getForeignKeys('quote_items'), 'name'), true)) {
            Schema::table('quote_items', fn (Blueprint $table) => $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['variant_id'] : 'fk_quote_items_variant'));
        }
        Schema::table('slugs', function (Blueprint $table): void {
            $table->dropUnique('uq_slugs_post_locale');
            $table->dropUnique('uq_slugs_page_locale');
        });
    }
};
