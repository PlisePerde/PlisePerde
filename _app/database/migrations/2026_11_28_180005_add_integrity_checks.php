<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * CHECK rules the schema documents name and the first migrations did not enforce. A CHECK passes when its expression is NULL, so
 * the conditional amount rules of promotions and the review reject reason now say `IS NOT NULL` (DBC-29, contract.md §3).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** table => constraint => expression */
    private const array CHECKS = [
        'users' => [
            'ck_users_dealer_number' => 'dealer_number IS NULL OR dealer_number >= 1',
            'ck_users_phone_verified' => 'phone_verified_at IS NULL OR phone IS NOT NULL',
        ],
        'orders' => ['ck_orders_currency_exponent' => 'currency_exponent BETWEEN 0 AND 4'],
        'promotions' => [
            'ck_promotions_buy_x_filled' => "discount_type <> 'buy_x_get_y' OR (buy_quantity IS NOT NULL AND get_quantity IS NOT NULL)",
            'ck_promotions_fixed_filled' => "discount_type <> 'fixed_amount' OR fixed_amount_minor IS NOT NULL",
            'ck_promotions_percent_filled' => "discount_type <> 'percent' OR discount_bp IS NOT NULL OR is_tiered = 1",
        ],
        'reviews' => ['ck_reviews_reject_filled' => "status <> 'rejected' OR reject_reason IS NOT NULL"],
    ];

    public function up(): void
    {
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

            foreach (array_keys($checks) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            }
        }
    }
};
