<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Job priority and the "needs replanning" mark (URT-26, URT-27), the quality checklist and its results (URT-18) and the
 * history of the promised delivery date (URT-29). docs/04-database/schema/inventory-production.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_jobs', function (Blueprint $table): void {
            $table->boolean('is_priority')->default(false);
            $table->boolean('needs_replanning')->default(false);
        });

        CheckedTable::create('quality_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('label', 200);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('category_id', 'fk_quality_items_category')->references('id')->on('categories')->cascadeOnDelete();
        });

        CheckedTable::create('production_quality_results', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('production_job_id');
            $table->unsignedInteger('job_version');
            $table->unsignedBigInteger('quality_checklist_item_id')->nullable();
            $table->string('label_snapshot', 200);
            $table->boolean('is_passed');
            $table->unsignedBigInteger('checked_by_user_id')->nullable();
            $table->dateTime('created_at');

            $table->index(['production_job_id', 'job_version'], 'ix_quality_results_job');
            $table->foreign('production_job_id', 'fk_quality_results_job')->references('id')->on('production_jobs')->restrictOnDelete();
            $table->foreign('quality_checklist_item_id', 'fk_quality_results_item')->references('id')->on('quality_checklist_items')->nullOnDelete();
            $table->foreign('checked_by_user_id', 'fk_quality_results_user')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_quality_results');
        Schema::dropIfExists('quality_checklist_items');
        Schema::table('production_jobs', fn (Blueprint $table) => $table->dropColumn(['is_priority', 'needs_replanning']));
    }
};
