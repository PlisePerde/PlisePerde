<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An open shortage can be pegged to the purchase order line that will cover it (K-03, ADR-0380): goods received on that line serve
 * the pegged shortages first. Additive and nullable, so every existing shortage stays unpegged and is served oldest first as before.
 * docs/04-database/schema/inventory-production.md.
 */
return new class extends Migration
{
    /** The SQLite rebuild that adds the foreign key switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string INDEX = 'ix_material_shortages_po_item';

    private const string FOREIGN_KEY = 'fk_material_shortages_po_item';

    public function up(): void
    {
        Schema::table('material_shortages', static function (Blueprint $table): void {
            $table->unsignedBigInteger('purchase_order_item_id')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            // Laravel's foreign() on SQLite rebuilds the table without its CHECKs; the rebuilder keeps them.
            SqliteCheckRebuilder::addForeignKey('material_shortages', 'purchase_order_item_id', 'purchase_order_items');
            Schema::table('material_shortages', static fn (Blueprint $table) => $table->index('purchase_order_item_id', self::INDEX));

            return;
        }

        Schema::table('material_shortages', static function (Blueprint $table): void {
            $table->index('purchase_order_item_id', self::INDEX);
            $table->foreign('purchase_order_item_id', self::FOREIGN_KEY)->references('id')->on('purchase_order_items')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('material_shortages', 'purchase_order_item_id', 'purchase_order_items');
            Schema::table('material_shortages', static fn (Blueprint $table) => $table->dropIndex(self::INDEX));
        } else {
            Schema::table('material_shortages', static function (Blueprint $table): void {
                $table->dropForeign(self::FOREIGN_KEY);
                $table->dropIndex(self::INDEX);
            });
        }

        Schema::table('material_shortages', static fn (Blueprint $table) => $table->dropColumn('purchase_order_item_id'));
    }
};
