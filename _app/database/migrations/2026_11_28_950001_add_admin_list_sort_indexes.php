<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin lists of tables that grow with traffic or with the catalogue read their default order from an index
 * (filament-panels.md, contract.md section 7); AdminListSortIndexTest asks the query planner for each list.
 */
return new class extends Migration
{
    private const array INDEXES = [
        'message_logs' => ['ix_message_logs_queued' => ['queued_at', 'id']],
        'media' => ['ix_media_created' => ['created_at', 'id']],
        'production_jobs' => ['ix_production_jobs_priority' => ['is_priority', 'id']],
        'appointments' => ['ix_appointments_preferred_date' => ['preferred_date', 'id']],
        'consents' => ['ix_consents_channel_time' => ['channel', 'purpose', 'occurred_at', 'id']],
        'suppression_list' => ['ix_suppression_created' => ['created_at', 'id']],
        'fx_rates' => ['ix_fx_rates_fetched' => ['fetched_at', 'id']],
        'failed_jobs' => ['ix_failed_jobs_failed' => ['failed_at', 'id']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, static function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as $index => $columns) {
                    $table->index($columns, $index);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, static function (Blueprint $table) use ($indexes): void {
                foreach (array_keys($indexes) as $index) {
                    $table->dropIndex($index);
                }
            });
        }
    }
};
