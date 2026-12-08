<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk price scope and spreadsheet batches (docs/adr/0176, T-3.8.02, T-3.8.03):
 * - `products.brand` and `product_tags` give the catalogue the brand and tag the bulk price change selects by;
 * - a batch may carry `option_group_ids` (the generic option values it moves) and the mode `sheet` (new prices read from a file);
 * - an item may target an `option_value` (the shared price of an option value) and then belongs to no single product.
 * Everything is additive; rows that already exist are untouched. Down removes the rows of the new kinds, which the older checks forbid.
 */
return new class extends Migration
{
    private const string MODE_OLD = "mode IN ('percent','fixed')";

    private const string MODE_NEW = "mode IN ('percent','fixed','sheet')";

    private const string TARGET_OLD = "target_type IN ('variant','matrix_cell','option_override')";

    private const string TARGET_NEW = "target_type IN ('variant','matrix_cell','option_override','option_value')";

    private const string AMOUNTS_OLD = "target_type = 'option_override' OR (old_minor >= 0 AND new_minor >= 0)";

    private const string AMOUNTS_NEW = "target_type IN ('option_override','option_value') OR (old_minor >= 0 AND new_minor >= 0)";

    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('brand', 100)->nullable();
            $table->index('brand', 'ix_products_brand');
        });

        CheckedTable::create('product_tags', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('tag', 50);

            $table->unique(['product_id', 'tag'], 'uq_product_tags_pair');
            $table->index('tag', 'ix_product_tags_tag');
            $table->foreign('product_id', 'fk_product_tags_product')->references('id')->on('products')->cascadeOnDelete();
        });

        $this->rebuild(withOptionGroups: true, mode: self::MODE_NEW, target: self::TARGET_NEW, amounts: self::AMOUNTS_NEW, productRequired: false);
    }

    public function down(): void
    {
        $newItems = DB::table('price_change_items')->where('target_type', 'option_value')->pluck('batch_id')->all();
        $newBatches = DB::table('price_change_batches')->where('mode', 'sheet')->pluck('id')->all();
        $drop = array_values(array_unique([...$newItems, ...$newBatches]));

        DB::table('price_change_items')->whereIn('batch_id', $drop)->delete();
        DB::table('price_change_batches')->whereIn('id', $drop)->delete();

        $this->rebuild(withOptionGroups: false, mode: self::MODE_OLD, target: self::TARGET_OLD, amounts: self::AMOUNTS_OLD, productRequired: true);

        Schema::dropIfExists('product_tags');
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('ix_products_brand');
            $table->dropColumn('brand');
        });
    }

    /**
     * MySQL swaps the CHECK constraints in place; SQLite cannot, so both tables are recreated and their rows copied back.
     */
    private function rebuild(bool $withOptionGroups, string $mode, string $target, string $amounts, bool $productRequired): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->alterMysql($withOptionGroups, $mode, $target, $amounts, $productRequired);

            return;
        }

        Schema::disableForeignKeyConstraints();
        DB::statement('CREATE TABLE price_change_batches_copy AS SELECT * FROM price_change_batches');
        DB::statement('CREATE TABLE price_change_items_copy AS SELECT * FROM price_change_items');
        Schema::drop('price_change_items');
        Schema::drop('price_change_batches');

        CheckedTable::create('price_change_batches', function (Blueprint $table) use ($withOptionGroups): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('status', 32);
            $table->string('mode', 32);
            $table->bigInteger('value');
            $table->boolean('include_option_overrides')->default(false);
            $table->json('product_ids');
            $table->string('note', 500)->nullable();
            $table->dateTime('run_at')->nullable();
            $table->dateTime('applied_at')->nullable();
            $table->dateTime('reverted_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            if ($withOptionGroups) {
                $table->json('option_group_ids')->nullable();
            }

            $table->unique('public_id', 'uq_price_change_batches_public_id');
            $table->foreign('created_by_user_id', 'fk_price_change_batches_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_price_change_batches_status' => "status IN ('scheduled','applied','reverted','failed')",
            'ck_price_change_batches_mode' => $mode,
            'ck_price_change_batches_include' => 'include_option_overrides IN (0, 1)',
        ]);

        CheckedTable::create('price_change_items', function (Blueprint $table) use ($productRequired): void {
            $table->id();
            $table->unsignedBigInteger('batch_id');
            $table->string('target_type', 32);
            $table->unsignedBigInteger('target_id');
            $productRequired ? $table->unsignedBigInteger('product_id') : $table->unsignedBigInteger('product_id')->nullable();
            $table->bigInteger('old_minor');
            $table->bigInteger('new_minor');

            $table->unique(['batch_id', 'target_type', 'target_id'], 'uq_price_change_items_target');
            $table->foreign('batch_id', 'fk_price_change_items_batch')->references('id')->on('price_change_batches')->restrictOnDelete();
        }, [
            'ck_price_change_items_target' => $target,
            'ck_price_change_items_amounts' => $amounts,
        ]);

        $columns = 'id, public_id, status, mode, value, include_option_overrides, product_ids, note, run_at, applied_at, reverted_at, last_error, created_by_user_id, created_at, updated_at';
        DB::statement("INSERT INTO price_change_batches ({$columns}) SELECT {$columns} FROM price_change_batches_copy");
        DB::statement('INSERT INTO price_change_items (id, batch_id, target_type, target_id, product_id, old_minor, new_minor) SELECT id, batch_id, target_type, target_id, product_id, old_minor, new_minor FROM price_change_items_copy');
        Schema::drop('price_change_items_copy');
        Schema::drop('price_change_batches_copy');
        Schema::enableForeignKeyConstraints();
    }

    private function alterMysql(bool $withOptionGroups, string $mode, string $target, string $amounts, bool $productRequired): void
    {
        if ($withOptionGroups) {
            Schema::table('price_change_batches', function (Blueprint $table): void {
                $table->json('option_group_ids')->nullable();
            });
        } else {
            Schema::table('price_change_batches', function (Blueprint $table): void {
                $table->dropColumn('option_group_ids');
            });
        }

        DB::statement('ALTER TABLE price_change_batches DROP CHECK ck_price_change_batches_mode');
        DB::statement('ALTER TABLE price_change_batches ADD CONSTRAINT ck_price_change_batches_mode CHECK ('.$mode.')');
        DB::statement('ALTER TABLE price_change_items DROP CHECK ck_price_change_items_target');
        DB::statement('ALTER TABLE price_change_items DROP CHECK ck_price_change_items_amounts');
        DB::statement('ALTER TABLE price_change_items MODIFY product_id BIGINT UNSIGNED '.($productRequired ? 'NOT NULL' : 'NULL'));
        DB::statement('ALTER TABLE price_change_items ADD CONSTRAINT ck_price_change_items_target CHECK ('.$target.')');
        DB::statement('ALTER TABLE price_change_items ADD CONSTRAINT ck_price_change_items_amounts CHECK ('.$amounts.')');
    }
};
