<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A synonym word keeps the spelling the editor typed beside its folded form (BX-01), and a group can widen the search in one
 * direction only (BX-03). Additive: an older row without a spelling shows its folded form.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array COLUMNS = ['search_synonym_groups' => 'is_one_way', 'search_synonym_terms' => 'is_source'];

    public function up(): void
    {
        Schema::table('search_synonym_terms', static fn (Blueprint $table) => $table->string('term', 100)->nullable());

        foreach (self::COLUMNS as $table => $column) {
            Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->boolean($column)->default(false));
            $name = "ck_{$table}_{$column}_bool";
            $rule = "{$column} IN (0, 1)";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::add($table, [$name => $rule])
                : DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$rule})");
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $column) {
            $name = "ck_{$table}_{$column}_bool";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::drop($table, [$name])
                : DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");

            Schema::table($table, static fn (Blueprint $blueprint) => $blueprint->dropColumn($column));
        }

        Schema::table('search_synonym_terms', static fn (Blueprint $table) => $table->dropColumn('term'));
    }
};
