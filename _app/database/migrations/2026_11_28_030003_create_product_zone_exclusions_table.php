<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products that are not sold in a zone (BLG-10): such a cart line is marked "not sold in this region" and checkout does not go on
 * until it is removed. No row means the product is sold wherever the zone sells.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_zone_exclusions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('zone_id');
            $table->dateTime('created_at')->nullable();

            $table->unique(['product_id', 'zone_id'], 'uq_product_zone_exclusions_pair');
            $table->index('zone_id', 'ix_product_zone_exclusions_zone');
            $table->foreign('product_id', 'fk_product_zone_exclusions_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('zone_id', 'fk_product_zone_exclusions_zone')->references('id')->on('zones')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_zone_exclusions');
    }
};
