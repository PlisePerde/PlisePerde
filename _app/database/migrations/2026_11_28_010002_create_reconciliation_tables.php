<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reconciliation runs and their findings (docs/04-database/schema/system.md, SSY-09): a check writes what differs and from where;
 * fixing it is a separate, reasoned step. Findings carry identifiers and amounts only, never personal data. Payment, stock and
 * order-amount checks share these two tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('reconciliation_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('check_key', 64);
            $table->string('status', 32)->collation('utf8mb4_0900_bin')->default('running');
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->unsignedInteger('checked_count')->nullable();
            $table->unsignedInteger('finding_count')->nullable();

            $table->index(['check_key', 'started_at'], 'ix_recon_runs_check');
        }, [
            'ck_recon_runs_status' => "status IN ('running','passed','findings','failed')",
        ]);

        CheckedTable::create('reconciliation_findings', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('reconciliation_run_id');
            $table->string('check_key', 64);
            $table->string('subject_key', 128)->collation('utf8mb4_0900_bin');
            $table->bigInteger('expected_value')->nullable();
            $table->bigInteger('actual_value')->nullable();
            $table->string('detail', 1000);
            $table->string('status', 32)->collation('utf8mb4_0900_bin')->default('open');
            $table->unsignedBigInteger('resolved_by_user_id')->nullable();
            $table->string('resolution_operation_key', 128)->nullable();
            $table->string('resolution_note', 1000)->nullable();
            // Set while a report still finds the difference, empty once it holds again: one open row per equation on both
            // engines (STK-12). The rows of the payment review queue never carry it.
            $table->string('active_key', 200)->collation('utf8mb4_0900_bin')->nullable();
            $table->dateTime('last_seen_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at');

            $table->unique('public_id', 'uq_recon_findings_public_id');
            $table->unique('active_key', 'uq_recon_findings_active');
            $table->index(['status', 'created_at', 'id'], 'ix_recon_findings_open');
            $table->foreign('reconciliation_run_id', 'fk_recon_findings_run')->references('id')->on('reconciliation_runs')->restrictOnDelete();
            $table->foreign('resolved_by_user_id', 'fk_recon_findings_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_recon_findings_status' => "status IN ('open','acknowledged','resolved')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_findings');
        Schema::dropIfExists('reconciliation_runs');
    }
};
