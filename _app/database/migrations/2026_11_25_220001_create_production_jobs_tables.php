<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production jobs and their append-only event log (docs/04-database/schema/inventory-production.md §4, SIP-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('production_jobs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('bill_of_materials_id')->nullable();
            $table->string('status', 32)->default('queued');
            $table->date('scheduled_date')->nullable();
            $table->unsignedInteger('capacity_units')->default(1);
            $table->unsignedBigInteger('capacity_area_mm2')->default(0);
            $table->json('cut_sheet_snapshot');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_production_jobs_public_id');
            $table->unique('order_item_id', 'uq_production_jobs_order_item');
            $table->index(['scheduled_date', 'status', 'id'], 'ix_production_jobs_schedule');
            $table->foreign(['order_id', 'order_item_id'], 'fk_production_jobs_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
        }, [
            'ck_production_jobs_status' => "status IN ('queued','scheduled','in_progress','done','qc_passed','rework','cancelled')",
        ]);

        CheckedTable::create('production_job_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('production_job_id');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('operation_key', 128)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->dateTime('occurred_at');

            $table->unique('operation_key', 'uq_production_job_events_operation');
            $table->foreign('production_job_id', 'fk_production_job_events_job')->references('id')->on('production_jobs')->restrictOnDelete();
            $table->foreign('actor_user_id', 'fk_production_job_events_actor')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_job_events');
        Schema::dropIfExists('production_jobs');
    }
};
