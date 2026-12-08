<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a product has cords or chains (child safety notice) and whether it holds electrical parts or batteries (disposal
 * notice); both bring ready texts in every language to the product page (H-03, H-07). Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array COLUMNS = ['has_cords', 'has_electrics'];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            Schema::table('products', static fn (Blueprint $table) => $table->boolean($column)->default(false));
            $name = "ck_products_{$column}_bool";
            $rule = "{$column} IN (0, 1)";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::add('products', [$name => $rule])
                : DB::statement("ALTER TABLE products ADD CONSTRAINT {$name} CHECK ({$rule})");
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $column) {
            $name = "ck_products_{$column}_bool";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::drop('products', [$name])
                : DB::statement("ALTER TABLE products DROP CHECK {$name}");

            Schema::table('products', static fn (Blueprint $table) => $table->dropColumn($column));
        }
    }
};
