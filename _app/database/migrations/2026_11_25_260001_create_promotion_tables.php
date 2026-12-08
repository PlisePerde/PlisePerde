<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coupon campaigns (docs/04-database/schema/marketing.md, SMK-02, SMK-03). This first slice covers code promotions with a
 * percent or fixed TRY discount; targets, eligibilities, tiers and translations are added by later migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('promotions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('kind', 32)->default('code');
            $table->string('discount_type', 32);
            $table->unsignedInteger('discount_bp')->nullable();
            $table->bigInteger('fixed_amount_minor')->nullable();
            $table->bigInteger('min_subtotal_minor')->nullable();
            $table->boolean('is_combinable')->default(false);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_customer_limit')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_promotions_public_id');
        }, [
            'ck_promotions_kind' => "kind IN ('automatic','code')",
            'ck_promotions_type' => "discount_type IN ('percent','fixed_amount')",
            'ck_promotions_percent' => "discount_type <> 'percent' OR (discount_bp BETWEEN 1 AND 10000)",
            'ck_promotions_fixed' => "discount_type <> 'fixed_amount' OR fixed_amount_minor > 0",
            'ck_promotions_window' => 'ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at',
            'ck_promotions_usage' => 'usage_limit IS NULL OR usage_count <= usage_limit',
            'ck_promotions_status' => "status IN ('draft','active','paused','ended')",
        ]);

        CheckedTable::create('promotion_codes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();

            $table->unique('code_key', 'uq_promotion_codes_code');
            $table->foreign('promotion_id', 'fk_promotion_codes_promotion')->references('id')->on('promotions')->restrictOnDelete();
        });

        CheckedTable::create('promotion_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->unsignedBigInteger('promotion_code_id')->nullable();
            $table->unsignedBigInteger('order_id');
            $table->char('customer_key', 64)->collation('utf8mb4_0900_bin');
            $table->bigInteger('discount_minor');
            $table->dateTime('created_at')->nullable();

            $table->unique(['order_id', 'promotion_id'], 'uq_promo_red_order_promo');
            $table->index(['promotion_id', 'customer_key'], 'ix_promo_red_customer');
            $table->foreign('promotion_id', 'fk_promo_red_promotion')->references('id')->on('promotions')->restrictOnDelete();
            $table->foreign('promotion_code_id', 'fk_promo_red_code')->references('id')->on('promotion_codes')->restrictOnDelete();
            $table->foreign('order_id', 'fk_promo_red_order')->references('id')->on('orders')->restrictOnDelete();
        }, [
            'ck_promo_red_discount' => 'discount_minor > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_redemptions');
        Schema::dropIfExists('promotion_codes');
        Schema::dropIfExists('promotions');
    }
};
