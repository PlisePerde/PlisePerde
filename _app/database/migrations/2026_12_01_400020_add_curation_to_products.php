<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the editor picked to show with a product: similar and complementary products and one guide (U-09). Ids only, read
 * leniently: a record that is gone or unpublished is skipped. Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_products_curation_json';

    private const int BYTES = 4096;

    public function up(): void
    {
        Schema::table('products', static fn (Blueprint $table) => $table->json('curation')->nullable());

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('products', [self::CHECK => 'curation IS NULL OR (json_valid(curation) AND length(CAST(curation AS BLOB)) <= '.self::BYTES.')']);

            return;
        }

        DB::statement('ALTER TABLE products ADD CONSTRAINT '.self::CHECK.' CHECK (curation IS NULL OR JSON_STORAGE_SIZE(curation) <= '.self::BYTES.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('products', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE products DROP CHECK '.self::CHECK);
        }

        Schema::table('products', static fn (Blueprint $table) => $table->dropColumn('curation'));
    }
};
