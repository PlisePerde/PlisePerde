<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An option's own price adjustment may be a discount, so a bulk price change must be able to record a negative old or new amount for
 * an `option_override` target. Variants and matrix cells stay non-negative. Rows are kept as they are.
 */
return new class extends Migration
{
    private const string CHECK = "target_type = 'option_override' OR (old_minor >= 0 AND new_minor >= 0)";

    private const string OLD_CHECK = 'old_minor >= 0 AND new_minor >= 0';

    public function up(): void
    {
        $this->replaceCheck(self::CHECK);
    }

    public function down(): void
    {
        $this->replaceCheck(self::OLD_CHECK);
    }

    private function replaceCheck(string $amounts): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE price_change_items DROP CHECK ck_price_change_items_amounts');
            DB::statement('ALTER TABLE price_change_items ADD CONSTRAINT ck_price_change_items_amounts CHECK ('.$amounts.')');

            return;
        }

        Schema::disableForeignKeyConstraints();
        DB::statement('CREATE TABLE price_change_items_copy AS SELECT * FROM price_change_items');
        Schema::drop('price_change_items');

        CheckedTable::create('price_change_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('batch_id');
            $table->string('target_type', 32);
            $table->unsignedBigInteger('target_id');
            $table->unsignedBigInteger('product_id');
            $table->bigInteger('old_minor');
            $table->bigInteger('new_minor');

            $table->unique(['batch_id', 'target_type', 'target_id'], 'uq_price_change_items_target');
            $table->foreign('batch_id', 'fk_price_change_items_batch')->references('id')->on('price_change_batches')->restrictOnDelete();
        }, [
            'ck_price_change_items_target' => "target_type IN ('variant','matrix_cell','option_override')",
            'ck_price_change_items_amounts' => $amounts,
        ]);

        DB::statement('INSERT INTO price_change_items (id, batch_id, target_type, target_id, product_id, old_minor, new_minor) SELECT id, batch_id, target_type, target_id, product_id, old_minor, new_minor FROM price_change_items_copy');
        Schema::drop('price_change_items_copy');
        Schema::enableForeignKeyConstraints();
    }
};
