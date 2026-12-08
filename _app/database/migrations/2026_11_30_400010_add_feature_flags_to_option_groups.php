<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An option group may describe a product instead of configuring it (room, use, certificate): it is never asked by the
 * configurator and becomes a category filter, optionally one tap away above the list (K-02, K-03). Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array COLUMNS = ['is_feature_only', 'is_quick_filter'];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            Schema::table('option_groups', static fn (Blueprint $table) => $table->boolean($column)->default(false));
            $name = "ck_option_groups_{$column}_bool";
            $rule = "{$column} IN (0, 1)";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::add('option_groups', [$name => $rule])
                : DB::statement("ALTER TABLE option_groups ADD CONSTRAINT {$name} CHECK ({$rule})");
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $column) {
            $name = "ck_option_groups_{$column}_bool";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::drop('option_groups', [$name])
                : DB::statement("ALTER TABLE option_groups DROP CHECK {$name}");

            Schema::table('option_groups', static fn (Blueprint $table) => $table->dropColumn($column));
        }
    }
};
