<?php

declare(strict_types=1);

use App\Services\Database\ImmutableRowTrigger;
use Illuminate\Database\Migrations\Migration;

/**
 * DBS-04-0006 / DBS-04-0266: the audit log and the stock ledger refuse UPDATE (and, for the ledger, DELETE) in the database
 * itself. No column or table changes. The audit log still allows DELETE because the retention task prunes old ordinary
 * entries with a query (RetainingCleanActivityLog); on the live server the application user should also lack the
 * UPDATE grant on it. A ledger row may only gain its `reverses_movement_id` link once and lose its actor when that user is erased.
 */
return new class extends Migration
{
    private const array LEDGER_FROZEN = [
        'id', 'inventory_level_id', 'material_id', 'material_lot_id', 'reservation_id', 'operation_key', 'reason',
        'delta_on_hand', 'delta_reserved', 'goods_receipt_item_id', 'production_job_id', 'return_item_id', 'note',
        'occurred_at', 'created_at', 'unit_cost_numerator_minor',
    ];

    public function up(): void
    {
        ImmutableRowTrigger::create('activity_log', refuseDelete: false);

        $frozen = ImmutableRowTrigger::anyChanged(self::LEDGER_FROZEN);
        $linkRewritten = '(OLD.reverses_movement_id IS NOT NULL AND '.ImmutableRowTrigger::anyChanged(['reverses_movement_id']).')';
        $actorSet = '(NEW.actor_user_id IS NOT NULL AND '.ImmutableRowTrigger::anyChanged(['actor_user_id']).')';
        ImmutableRowTrigger::create('inventory_movements', "({$frozen} OR {$linkRewritten} OR {$actorSet})");
    }

    public function down(): void
    {
        ImmutableRowTrigger::drop('activity_log');
        ImmutableRowTrigger::drop('inventory_movements');
    }
};
