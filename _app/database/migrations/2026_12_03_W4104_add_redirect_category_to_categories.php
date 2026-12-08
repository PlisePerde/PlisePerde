<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where the address of an archived category goes (AF-03, ADR-0621): another category chosen by the editor, answered with a 301;
 * without one the address stays gone (410). Additive and nullable. MySQL cannot hold a CHECK that names the auto-increment `id`,
 * so "not itself" is kept by the form and by RemovedContent, which treats a loop as gone. docs/04-database/schema/catalog.md.
 */
return new class extends Migration
{
    /** The SQLite rebuild that adds the foreign key switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string FOREIGN_KEY = 'fk_categories_redirect';

    public function up(): void
    {
        Schema::table('categories', static function (Blueprint $table): void {
            $table->unsignedBigInteger('redirect_category_id')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('categories', 'redirect_category_id', 'categories');

            return;
        }

        Schema::table('categories', static function (Blueprint $table): void {
            $table->foreign('redirect_category_id', self::FOREIGN_KEY)->references('id')->on('categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('categories', 'redirect_category_id', 'categories');
        } else {
            Schema::table('categories', static fn (Blueprint $table) => $table->dropForeign(self::FOREIGN_KEY));
        }

        Schema::table('categories', static fn (Blueprint $table) => $table->dropColumn('redirect_category_id'));
    }
};
