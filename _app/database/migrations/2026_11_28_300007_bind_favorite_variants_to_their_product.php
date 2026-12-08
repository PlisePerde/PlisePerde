<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A favourite's variant must be a variant of the favourite's product (DBC-34): the single column key allowed any variant. The
 * composite key reads the unique (product_id, id) of product_variants; a row without a variant stays allowed.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string SQLITE_SINGLE = 'foreign key("variant_id") references "product_variants"("id") on delete restrict';

    private const string SQLITE_COMPOSITE = 'foreign key("product_id", "variant_id") references "product_variants"("product_id", "id") on delete restrict';

    public function up(): void
    {
        // A variant of another product is not a choice the member made; the favourite keeps the product.
        DB::table('favorites')->whereNotNull('variant_id')->whereNotExists(static function ($query): void {
            $query->select(DB::raw(1))->from('product_variants')->whereColumn('product_variants.id', 'favorites.variant_id')->whereColumn('product_variants.product_id', 'favorites.product_id');
        })->update(['variant_id' => null]);

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::replaceForeignKey('favorites', self::SQLITE_SINGLE, self::SQLITE_COMPOSITE);

            return;
        }

        Schema::table('favorites', static function (Blueprint $table): void {
            $table->dropForeign('fk_favorites_variant');
            $table->foreign(['product_id', 'variant_id'], 'fk_favorites_variant_of_product')->references(['product_id', 'id'])->on('product_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::replaceForeignKey('favorites', self::SQLITE_COMPOSITE, self::SQLITE_SINGLE);

            return;
        }

        Schema::table('favorites', static function (Blueprint $table): void {
            $table->dropForeign('fk_favorites_variant_of_product');
            $table->foreign('variant_id', 'fk_favorites_variant')->references('id')->on('product_variants')->restrictOnDelete();
        });
    }
};
