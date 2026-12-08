<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A goods receipt line that carries a purchase price carries all of it: price, price unit and currency are set together or all
 * empty (DB-03, ADR 0090). The other nullable *_minor columns are optional by design and take their currency from the parent row.
 * MySQL only (SQLite cannot add a CHECK to an existing table without rebuilding it; there GoodsReceiptService writes the trio together).
 * Existing rows are checked first and the migration stops with the count instead of altering anything.
 */
return new class extends Migration
{
    private const string CHECK = 'ck_gr_items_price_pair';

    private const string EXPRESSION = '(unit_price_minor IS NULL) = (currency_code IS NULL) AND (unit_price_minor IS NULL) = (price_unit_qty IS NULL)';

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $broken = DB::table('goods_receipt_items')->whereRaw('NOT ('.self::EXPRESSION.')')->count();

        if ($broken > 0) {
            throw new RuntimeException("{$broken} goods receipt line(s) hold a partial price; complete or clear them before this migration.");
        }

        DB::statement('ALTER TABLE goods_receipt_items ADD CONSTRAINT '.self::CHECK.' CHECK ('.self::EXPRESSION.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('ALTER TABLE goods_receipt_items DROP CHECK '.self::CHECK);
    }
};
