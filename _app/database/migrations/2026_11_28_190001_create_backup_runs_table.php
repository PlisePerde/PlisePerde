<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per backup run and destination (SSY-08, docs/04-database/schema/system.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('backup_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 32);
            $table->string('trigger', 32);
            $table->string('status', 32)->collation('utf8mb4_0900_bin')->default('running');
            $table->string('destination_key', 64);
            $table->string('archive_name', 255)->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->char('checksum_sha256', 64)->nullable();
            $table->boolean('is_encrypted')->default(true);
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->string('error_message', 1000)->nullable();
            $table->dateTime('restore_tested_at')->nullable();

            $table->index(['kind', 'started_at'], 'ix_backup_runs_kind_time');
        }, [
            'ck_backup_runs_kind' => "kind IN ('full','db','files')",
            // `trigger` is a reserved word in MySQL.
            'ck_backup_runs_trigger' => "`trigger` IN ('schedule','manual','pre_migration')",
            'ck_backup_runs_status' => "status IN ('running','succeeded','failed')",
            'ck_backup_runs_is_encrypted_bool' => 'is_encrypted IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_runs');
    }
};
