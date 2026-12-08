<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Last run of every scheduled task, so monitoring can alert when the cron stops (docs/04-database/schema/system.md, ADR-0390).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('scheduler_heartbeats', function (Blueprint $table): void {
            $table->id();
            $table->string('task_key', 64);
            $table->dateTime('last_started_at');
            $table->dateTime('last_finished_at')->nullable();
            $table->string('last_status', 32);
            $table->unsignedInteger('last_duration_ms')->nullable();
            $table->datetimes();

            $table->unique('task_key', 'uq_sched_hb_task');
        }, [
            'ck_sched_hb_status' => "last_status IN ('ok','failed')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_heartbeats');
    }
};
