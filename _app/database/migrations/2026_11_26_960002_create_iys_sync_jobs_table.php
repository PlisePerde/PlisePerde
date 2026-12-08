<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hand-over of permission events to the İYS and back (docs/04-database/schema/marketing.md §4, docs/08-legal/iys.md IYS-12…IYS-15).
 * An outbound job carries one `consents` row to the İYS; an inbound job records a change the İYS made that was applied here.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('iys_sync_jobs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('consent_id');
            $table->string('direction', 16);
            $table->string('status', 16)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('last_error_code', 64)->nullable();
            $table->dateTime('next_attempt_at');
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['direction', 'status', 'next_attempt_at', 'id'], 'ix_iys_sync_jobs_due');
            $table->unique(['consent_id', 'direction'], 'uq_iys_sync_jobs_consent_direction');
            $table->foreign('consent_id', 'fk_iys_sync_jobs_consent')->references('id')->on('consents')->cascadeOnDelete();
        }, [
            'ck_iys_sync_jobs_direction' => "direction in ('outbound', 'inbound')",
            'ck_iys_sync_jobs_status' => "status in ('pending', 'done', 'failed', 'cancelled')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('iys_sync_jobs');
    }
};
