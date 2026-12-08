<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The rich part of a product description per language: the same block document pages and posts use (U-03, U-05). Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_product_translations_content_blocks_json';

    private const int BYTES = 524288;

    public function up(): void
    {
        Schema::table('product_translations', static fn (Blueprint $table) => $table->json('content_blocks')->nullable());

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('product_translations', [self::CHECK => 'content_blocks IS NULL OR (json_valid(content_blocks) AND length(CAST(content_blocks AS BLOB)) <= '.self::BYTES.')']);

            return;
        }

        DB::statement('ALTER TABLE product_translations ADD CONSTRAINT '.self::CHECK.' CHECK (content_blocks IS NULL OR JSON_STORAGE_SIZE(content_blocks) <= '.self::BYTES.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('product_translations', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE product_translations DROP CHECK '.self::CHECK);
        }

        Schema::table('product_translations', static fn (Blueprint $table) => $table->dropColumn('content_blocks'));
    }
};
