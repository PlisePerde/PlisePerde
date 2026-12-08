<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Five link columns held an id with no foreign key on either engine (the actor who reversed a receipt, decided a cancellation or
 * proved a shipment, the movement a ledger row reverses, the picture of a menu item). An orphan row stops the migration before
 * anything changes. MySQL gets plain keys; SQLite is rebuilt by `SqliteCheckRebuilder` so every CHECK and trigger stays.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /**
     * @var list<array{table: string, column: string, name: string, references: string, onDelete: 'restrict'|'set null'}>
     */
    private const array LINKS = [
        ['table' => 'returns', 'column' => 'shipment_proof_by_user_id', 'name' => 'fk_returns_proof_by_user', 'references' => 'users', 'onDelete' => 'set null'],
        ['table' => 'goods_receipts', 'column' => 'reversed_by_user_id', 'name' => 'fk_goods_receipts_reversed_by', 'references' => 'users', 'onDelete' => 'set null'],
        ['table' => 'inventory_movements', 'column' => 'reverses_movement_id', 'name' => 'fk_inventory_movements_reverses', 'references' => 'inventory_movements', 'onDelete' => 'restrict'],
        ['table' => 'menu_items', 'column' => 'picture_media_id', 'name' => 'fk_menu_items_picture_media', 'references' => 'media', 'onDelete' => 'set null'],
        ['table' => 'order_cancellation_requests', 'column' => 'decided_by_user_id', 'name' => 'fk_cancellation_decided_by_user', 'references' => 'users', 'onDelete' => 'set null'],
    ];

    public function up(): void
    {
        foreach (self::LINKS as $link) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::addForeignKey($link['table'], $link['column'], $link['references'], 'id', $link['onDelete']);

                continue;
            }

            Schema::table($link['table'], static function (Blueprint $table) use ($link): void {
                $key = $table->foreign($link['column'], $link['name'])->references('id')->on($link['references']);
                $link['onDelete'] === 'set null' ? $key->nullOnDelete() : $key->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::LINKS) as $link) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::dropForeignKey($link['table'], $link['column'], $link['references']);

                continue;
            }

            Schema::table($link['table'], static fn (Blueprint $table) => $table->dropForeign($link['name']));
        }
    }
};
