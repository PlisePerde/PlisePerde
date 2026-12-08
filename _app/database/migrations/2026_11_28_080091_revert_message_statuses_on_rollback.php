<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rollback data step of the delivery tracking columns (MIG-03): the new statuses become `failed` before the CHECK is narrowed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nothing to do: this step only undoes data on rollback.
    }

    public function down(): void
    {
        DB::table('message_logs')->whereIn('status', ['skipped', 'blocked'])->update(['status' => 'failed']);
    }
};
