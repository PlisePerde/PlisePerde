<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes of the work-queue orders: production jobs by priority then planned day (the priority runs downwards, the day
 * upwards, so the index states both directions) and stock alerts by level then waiting time.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE INDEX ix_production_jobs_queue ON production_jobs (is_priority DESC, scheduled_date ASC, id ASC)');
        Schema::table('stock_alerts', static fn (Blueprint $table) => $table->index(['level', 'opened_at', 'id'], 'ix_stock_alerts_queue'));
    }

    public function down(): void
    {
        Schema::table('stock_alerts', static fn (Blueprint $table) => $table->dropIndex('ix_stock_alerts_queue'));
        Schema::table('production_jobs', static fn (Blueprint $table) => $table->dropIndex('ix_production_jobs_queue'));
    }
};
