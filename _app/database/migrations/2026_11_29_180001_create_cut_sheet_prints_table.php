<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every time a production job's sheet is printed (F-01): when, by whom and whether it had been printed before. Append only,
 * so the same blind is not cut twice from a second sheet nobody knew about.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        CheckedTable::create('cut_sheet_prints', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('production_job_id');
            $table->dateTime('printed_at');
            $table->unsignedBigInteger('printed_by_user_id')->nullable();
            $table->boolean('is_reprint');

            $table->index(['production_job_id', 'printed_at'], 'ix_cut_sheet_prints_job');
            $table->foreign('production_job_id', 'fk_cut_sheet_prints_job')->references('id')->on('production_jobs')->cascadeOnDelete();
            $table->foreign('printed_by_user_id', 'fk_cut_sheet_prints_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_cut_sheet_prints_is_reprint_bool' => 'is_reprint IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cut_sheet_prints');
    }
};
