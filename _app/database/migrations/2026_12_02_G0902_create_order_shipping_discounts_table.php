<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which promotion paid how much of an order's shipping discount (docs/04-database/schema/marketing.md, ADR-0390). The sum stays on
 * `orders.shipping_discount_minor`; this table only explains it, one row per order and promotion.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_shipping_discounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('promotion_id');
            $table->bigInteger('amount_minor');

            $table->unique(['order_id', 'promotion_id'], 'uq_ord_ship_disc');
            $table->index('promotion_id', 'ix_ord_ship_disc_promotion');
            $table->foreign('order_id', 'fk_ord_ship_disc_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('promotion_id', 'fk_ord_ship_disc_promotion')->references('id')->on('promotions')->restrictOnDelete();
        }, [
            'ck_ord_ship_disc_amount' => 'amount_minor > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_shipping_discounts');
    }
};
