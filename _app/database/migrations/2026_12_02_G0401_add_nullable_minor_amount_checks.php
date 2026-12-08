<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nullable *_minor columns that no CHECK guarded yet (DB-03, contract.md §3): an amount is never negative, a pair that is written
 * together stays together, and a range keeps its order. Additive on both engines. Existing rows are counted first and the
 * migration stops with the number instead of altering anything.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** table => constraint => expression */
    private const array CHECKS = [
        'cart_items' => [
            'ck_cart_items_minor_amounts' => '(quoted_unit_price_minor IS NULL OR quoted_unit_price_minor >= 0) AND (quoted_entered_unit_minor IS NULL OR quoted_entered_unit_minor >= 0) AND (fixed_unit_net_minor IS NULL OR fixed_unit_net_minor >= 0) AND (previous_unit_price_minor IS NULL OR previous_unit_price_minor >= 0)',
        ],
        'promotions' => [
            'ck_promotions_subtotal_range' => '(min_subtotal_minor IS NULL OR min_subtotal_minor >= 0) AND (max_subtotal_minor IS NULL OR max_subtotal_minor >= 0) AND (min_subtotal_minor IS NULL OR max_subtotal_minor IS NULL OR max_subtotal_minor >= min_subtotal_minor)',
        ],
        'shipments' => [
            'ck_shipments_cost_minor' => 'shipping_cost_minor IS NULL OR shipping_cost_minor >= 0',
        ],
        'measurement_review_items' => [
            'ck_measurement_items_total_pair' => '(old_total_minor IS NULL) = (new_total_minor IS NULL) AND (old_total_minor IS NULL OR (old_total_minor >= 0 AND new_total_minor >= 0))',
        ],
    ];

    public function up(): void
    {
        $broken = [];

        foreach (self::CHECKS as $table => $checks) {
            foreach ($checks as $name => $expression) {
                $count = DB::table($table)->whereRaw('NOT ('.$expression.')')->count();

                if ($count > 0) {
                    $broken[] = "{$table}.{$name}: {$count}";
                }
            }
        }

        if ($broken !== []) {
            throw new RuntimeException('Rows break the new amount rules, fix them first: '.implode('; ', $broken));
        }

        foreach (self::CHECKS as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, $checks);

                continue;
            }

            foreach ($checks as $name => $expression) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            }
        }
    }

    public function down(): void
    {
        foreach (self::CHECKS as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, array_keys($checks));

                continue;
            }

            // A check can be absent: the measurement review tables (Z101) come back from their own migrations without it.
            $present = DB::table('information_schema.TABLE_CONSTRAINTS')->where('TABLE_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->where('CONSTRAINT_TYPE', 'CHECK')->pluck('CONSTRAINT_NAME')->all();

            foreach (array_intersect(array_keys($checks), $present) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            }
        }
    }
};
