<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Carriers, zone transit times, rate tiers, product packaging and cart quotes (docs/04-database/schema/shipping.md).
 * Desi is stored in thousandths (2.773 desi = 2773) so no float ever reaches the database.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('shipping_carriers', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 32);
            $table->string('name', 100);
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('desi_divisor')->nullable();
            $table->unsignedInteger('max_length_mm')->nullable();
            $table->unsignedInteger('max_weight_g')->nullable();
            $table->string('rounding', 16)->default('ceil_integer');
            $table->boolean('supports_cod')->default(false);
            $table->string('tracking_method', 16)->default('none');
            $table->string('tracking_url_template', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->datetimes();

            $table->unique('code_key', 'uq_shipping_carriers_code');
        }, [
            'ck_shipping_carriers_code' => "code_key IN ('aras', 'yurtici', 'mng', 'ups', 'custom')",
            'ck_shipping_carriers_rounding' => "rounding IN ('ceil_integer', 'ceil_half', 'none')",
            'ck_shipping_carriers_tracking' => "tracking_method IN ('webhook', 'poll', 'none')",
            'ck_shipping_carriers_divisor' => 'desi_divisor IS NULL OR desi_divisor > 0',
        ]);

        CheckedTable::create('shipping_carrier_zones', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('carrier_id');
            $table->unsignedBigInteger('zone_id');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('transit_min_days');
            $table->unsignedSmallInteger('transit_max_days');
            $table->datetimes();

            $table->unique(['carrier_id', 'zone_id'], 'uq_shipping_carrier_zones');
            $table->foreign('carrier_id', 'fk_shipping_carrier_zones_carrier')->references('id')->on('shipping_carriers')->cascadeOnDelete();
            $table->foreign('zone_id', 'fk_shipping_carrier_zones_zone')->references('id')->on('zones')->restrictOnDelete();
        }, [
            'ck_shipping_carrier_zones_transit' => 'transit_min_days <= transit_max_days',
        ]);

        CheckedTable::create('shipping_rates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('carrier_id');
            $table->unsignedBigInteger('zone_id');
            $table->string('basis', 24);
            $table->unsignedBigInteger('range_from_milli')->nullable();
            $table->unsignedBigInteger('range_to_milli')->nullable();
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('amount_minor');
            $table->datetimes();

            $table->index(['carrier_id', 'zone_id', 'basis', 'range_to_milli'], 'ix_shipping_rates_lookup');
            $table->foreign('carrier_id', 'fk_shipping_rates_carrier')->references('id')->on('shipping_carriers')->cascadeOnDelete();
            $table->foreign('zone_id', 'fk_shipping_rates_zone')->references('id')->on('zones')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_shipping_rates_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_shipping_rates_basis' => "basis IN ('chargeable_desi', 'weight', 'fixed')",
            'ck_shipping_rates_range' => "(basis = 'fixed' AND range_from_milli IS NULL AND range_to_milli IS NULL) OR (basis <> 'fixed' AND range_from_milli IS NOT NULL AND range_to_milli IS NOT NULL AND range_from_milli < range_to_milli)",
        ]);

        CheckedTable::create('product_packaging', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('section_width_mm');
            $table->unsignedInteger('section_height_mm');
            $table->unsignedInteger('base_weight_g')->default(0);
            $table->unsignedInteger('weight_per_m2_g')->default(0);
            $table->datetimes();

            $table->unique('product_id', 'uq_product_packaging_product');
            $table->foreign('product_id', 'fk_product_packaging_product')->references('id')->on('products')->cascadeOnDelete();
        }, [
            'ck_product_packaging_section' => 'section_width_mm > 0 AND section_height_mm > 0',
        ]);

        CheckedTable::create('shipping_quotes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_shipping_quotes_public_id');
            $table->unsignedBigInteger('cart_id');
            $table->unsignedInteger('cart_version');
            $table->unsignedBigInteger('carrier_id');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedSmallInteger('transit_min_days');
            $table->unsignedSmallInteger('transit_max_days');
            $table->string('source', 16);
            $table->unsignedBigInteger('chargeable_desi_milli')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('created_at');

            $table->index(['cart_id', 'expires_at'], 'ix_shipping_quotes_cart');
            $table->foreign('cart_id', 'fk_shipping_quotes_cart')->references('id')->on('carts')->cascadeOnDelete();
            $table->foreign('carrier_id', 'fk_shipping_quotes_carrier')->references('id')->on('shipping_carriers')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_shipping_quotes_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_shipping_quotes_source' => "source IN ('table', 'api', 'fixed')",
            'ck_shipping_quotes_transit' => 'transit_min_days <= transit_max_days',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_quotes');
        Schema::dropIfExists('product_packaging');
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('shipping_carrier_zones');
        Schema::dropIfExists('shipping_carriers');
    }
};
