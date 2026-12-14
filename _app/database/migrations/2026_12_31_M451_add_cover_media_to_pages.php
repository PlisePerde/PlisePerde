<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The card picture of a comparison page (spec 079): one library picture per page, the same in every language (its alt text is
 * the library's per-language text). The library folder the pictures are kept in is made by the seeder and by M452.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('pages', static function (Blueprint $table): void {
            $table->unsignedBigInteger('cover_media_id')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('pages', 'cover_media_id', 'media', 'id', 'set null');
        } else {
            Schema::table('pages', static function (Blueprint $table): void {
                $table->foreign('cover_media_id', 'fk_pages_cover_media')->references('id')->on('media')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('pages', 'cover_media_id', 'media');
        } else {
            Schema::table('pages', static fn (Blueprint $table) => $table->dropForeign('fk_pages_cover_media'));
        }

        Schema::table('pages', static fn (Blueprint $table) => $table->dropColumn('cover_media_id'));
    }
};
