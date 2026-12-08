<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the configurator needs to explain a choice (arayuzyapilacaklar.md W-03…W-08, U-07, U-08): which group is asked before
 * the size, how to measure for a value, the clearance it needs, what a fabric is made of and what a product cannot do.
 * Every column is optional; nothing existing changes.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array FLAGS = ['option_groups' => 'is_asked_before_size', 'options' => 'is_wet_area_suitable'];

    public function up(): void
    {
        Schema::table('options', function (Blueprint $table): void {
            $table->string('colour_family_key', 32)->nullable();
            $table->unsignedInteger('min_clearance_mm')->nullable();
        });

        foreach (self::FLAGS as $name => $column) {
            Schema::table($name, static fn (Blueprint $table) => $table->boolean($column)->default(false));
            $check = "ck_{$name}_{$column}_bool";
            $rule = "{$column} IN (0, 1)";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::add($name, [$check => $rule])
                : DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$check} CHECK ({$rule})");
        }

        Schema::table('option_translations', function (Blueprint $table): void {
            $table->string('composition', 500)->nullable();
            $table->string('care_text', 1000)->nullable();
            $table->text('measuring_text')->nullable();
            $table->string('clearance_label', 200)->nullable();
        });

        Schema::table('product_translations', function (Blueprint $table): void {
            $table->text('limitations')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_translations', function (Blueprint $table): void {
            $table->dropColumn('limitations');
        });
        Schema::table('option_translations', function (Blueprint $table): void {
            $table->dropColumn(['composition', 'care_text', 'measuring_text', 'clearance_label']);
        });
        foreach (self::FLAGS as $name => $column) {
            $check = "ck_{$name}_{$column}_bool";

            DB::getDriverName() === 'sqlite'
                ? SqliteCheckRebuilder::drop($name, [$check])
                : DB::statement("ALTER TABLE {$name} DROP CHECK {$check}");

            Schema::table($name, static fn (Blueprint $table) => $table->dropColumn($column));
        }

        Schema::table('options', function (Blueprint $table): void {
            $table->dropColumn(['colour_family_key', 'min_clearance_mm']);
        });
    }
};
