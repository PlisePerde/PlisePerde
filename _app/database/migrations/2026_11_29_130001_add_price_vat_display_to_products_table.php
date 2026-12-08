<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A product's own way of listing its price: with VAT ("included") or as "+ VAT" ("excluded"). Empty follows the zone's setting
 * (user decision 29.11.2026). Additive.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CHECK = 'ck_products_price_vat_display';

    private const string RULE = "price_vat_display IS NULL OR price_vat_display IN ('included', 'excluded')";

    public function up(): void
    {
        Schema::table('products', static function (Blueprint $table): void {
            $column = $table->string('price_vat_display', 8)->nullable();

            if (DB::getDriverName() !== 'sqlite') {
                $column->collation('utf8mb4_0900_bin');
            }
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('products', [self::CHECK => self::RULE]);

            return;
        }

        DB::statement('ALTER TABLE products ADD CONSTRAINT '.self::CHECK.' CHECK ('.self::RULE.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('products', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE products DROP CHECK '.self::CHECK);
        }

        Schema::table('products', static fn (Blueprint $table) => $table->dropColumn('price_vat_display'));
    }
};
