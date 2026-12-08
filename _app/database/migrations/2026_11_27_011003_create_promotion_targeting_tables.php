<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which products a promotion applies to (included or excluded) and who may use it (docs/04-database/schema/marketing.md section 2).
 * No target row means every product; no eligibility row means everyone.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('promotion_targets', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->string('target_kind', 32);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->boolean('is_excluded')->default(false);
            $table->string('target_key', 64);

            $table->unique(['promotion_id', 'target_key', 'is_excluded'], 'uq_promotion_targets_key');
            $table->foreign('promotion_id', 'fk_promotion_targets_promotion')->references('id')->on('promotions')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_promotion_targets_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('category_id', 'fk_promotion_targets_category')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('variant_id', 'fk_promotion_targets_variant')->references('id')->on('product_variants')->cascadeOnDelete();
        }, [
            'ck_promotion_targets_arc' => "(target_kind = 'product' and product_id is not null and category_id is null and variant_id is null)"
                ." or (target_kind = 'category' and category_id is not null and product_id is null and variant_id is null)"
                ." or (target_kind = 'variant' and variant_id is not null and product_id is null and category_id is null)",
        ]);

        CheckedTable::create('promotion_eligibilities', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->string('eligibility_kind', 32);
            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('customer_group_id')->nullable();
            $table->unsignedBigInteger('segment_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('channel_key', 32)->nullable();
            $table->string('eligibility_key', 64);

            $table->unique(['promotion_id', 'eligibility_key'], 'uq_promotion_eligibilities_key');
            $table->foreign('promotion_id', 'fk_promotion_eligibilities_promotion')->references('id')->on('promotions')->cascadeOnDelete();
            $table->foreign('zone_id', 'fk_promotion_eligibilities_zone')->references('id')->on('zones')->cascadeOnDelete();
            $table->foreign('customer_group_id', 'fk_promotion_eligibilities_group')->references('id')->on('customer_groups')->cascadeOnDelete();
            $table->foreign('segment_id', 'fk_promotion_eligibilities_segment')->references('id')->on('segments')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_promotion_eligibilities_user')->references('id')->on('users')->cascadeOnDelete();
        }, [
            'ck_promotion_eligibilities_arc' => "(eligibility_kind = 'zone' and zone_id is not null and customer_group_id is null and segment_id is null and user_id is null and channel_key is null)"
                ." or (eligibility_kind = 'customer_group' and customer_group_id is not null and zone_id is null and segment_id is null and user_id is null and channel_key is null)"
                ." or (eligibility_kind = 'segment' and segment_id is not null and zone_id is null and customer_group_id is null and user_id is null and channel_key is null)"
                ." or (eligibility_kind = 'user' and user_id is not null and zone_id is null and customer_group_id is null and segment_id is null and channel_key is null)"
                ." or (eligibility_kind = 'channel' and channel_key is not null and zone_id is null and customer_group_id is null and segment_id is null and user_id is null)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_eligibilities');
        Schema::dropIfExists('promotion_targets');
    }
};
