<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The optional three point measurement behind a team size: width at the top, middle and bottom, height left, centre and right
 * (L-05, ADR 0321). Either all three of a side are stored or none. Additive.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const array AXES = [
        'ck_measurement_items_width_points' => ['team_width_top_mm', 'team_width_middle_mm', 'team_width_bottom_mm'],
        'ck_measurement_items_height_points' => ['team_height_left_mm', 'team_height_center_mm', 'team_height_right_mm'],
    ];

    public function up(): void
    {
        Schema::table('measurement_review_items', static function (Blueprint $table): void {
            foreach (array_merge(...array_values(self::AXES)) as $column) {
                $table->unsignedInteger($column)->nullable();
            }
        });

        $checks = array_map(static function (array $columns): string {
            [$a, $b, $c] = $columns;

            return "({$a} IS NULL AND {$b} IS NULL AND {$c} IS NULL) OR ({$a} IS NOT NULL AND {$b} IS NOT NULL AND {$c} IS NOT NULL AND {$a} > 0 AND {$b} > 0 AND {$c} > 0)";
        }, self::AXES);

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('measurement_review_items', $checks);

            return;
        }

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE measurement_review_items ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('measurement_review_items', array_keys(self::AXES));
        } else {
            foreach (array_keys(self::AXES) as $name) {
                DB::statement('ALTER TABLE measurement_review_items DROP CHECK '.$name);
            }
        }

        Schema::table('measurement_review_items', static fn (Blueprint $table) => $table->dropColumn(array_merge(...array_values(self::AXES))));
    }
};
