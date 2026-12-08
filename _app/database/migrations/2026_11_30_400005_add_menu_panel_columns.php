<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A header menu item can open as a wide panel with pictures (N-01, N-02). The picture is a library file; its use is
 * registered in `media_usages`, so no foreign key repeats it here. Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_menu_items_is_wide_bool';

    public function up(): void
    {
        Schema::table('menu_items', static function (Blueprint $table): void {
            $table->unsignedBigInteger('picture_media_id')->nullable();
        });
        Schema::table('menu_items', static fn (Blueprint $table) => $table->boolean('is_wide')->default(false));

        DB::getDriverName() === 'sqlite'
            ? SqliteCheckRebuilder::add('menu_items', [self::CHECK => 'is_wide IN (0, 1)'])
            : DB::statement('ALTER TABLE menu_items ADD CONSTRAINT '.self::CHECK.' CHECK (is_wide IN (0, 1))');
    }

    public function down(): void
    {
        DB::getDriverName() === 'sqlite'
            ? SqliteCheckRebuilder::drop('menu_items', [self::CHECK])
            : DB::statement('ALTER TABLE menu_items DROP CHECK '.self::CHECK);

        Schema::table('menu_items', static fn (Blueprint $table) => $table->dropColumn(['is_wide', 'picture_media_id']));
    }
};
