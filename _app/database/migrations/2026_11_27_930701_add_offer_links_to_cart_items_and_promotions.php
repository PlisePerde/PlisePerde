<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Offer measurement and the offer-specific discount (docs/03-domain/campaigns.md KMP-43, KMP-45):
 * - `cart_items.offer_id` remembers which offer brought the line into the cart, so an order can be counted for that offer;
 * - `promotions.offer_id` marks the automatic promotion that carries an offer's own discount, so the one promotion engine prices it
 *   (and so the catalogue never shows it as a product sale price).
 * Both columns are nullable and additive; existing rows are untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('offer_id')->nullable();
            $table->foreign('offer_id', 'fk_cart_items_offer')->references('id')->on('offers')->nullOnDelete();
        });

        Schema::table('promotions', function (Blueprint $table): void {
            $table->unsignedBigInteger('offer_id')->nullable();
            $table->unique('offer_id', 'uq_promotions_offer');
            $table->foreign('offer_id', 'fk_promotions_offer')->references('id')->on('offers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // SQLite keeps no constraint names, so it drops the foreign key by its column; MySQL drops it by the name given in up().
        $sqlite = DB::getDriverName() === 'sqlite';

        Schema::table('promotions', function (Blueprint $table) use ($sqlite): void {
            $table->dropForeign($sqlite ? ['offer_id'] : 'fk_promotions_offer');

            $table->dropUnique('uq_promotions_offer');
            $table->dropColumn('offer_id');
        });

        Schema::table('cart_items', function (Blueprint $table) use ($sqlite): void {
            $table->dropForeign($sqlite ? ['offer_id'] : 'fk_cart_items_offer');

            $table->dropColumn('offer_id');
        });
    }
};
