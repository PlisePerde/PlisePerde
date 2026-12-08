<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quality-control photos of a production job (docs/03-domain/production.md URT-19, ADR 0131). Files stay on the private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('production_qc_photos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('production_job_id');
            $table->string('path', 255);
            $table->char('sha256', 64);
            $table->unsignedInteger('size_kb');
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->dateTime('created_at');

            $table->unique('path', 'uq_production_qc_photos_path');
            $table->unique(['production_job_id', 'sha256'], 'uq_production_qc_photos_content');
            $table->foreign('production_job_id', 'fk_production_qc_photos_job')->references('id')->on('production_jobs')->cascadeOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_production_qc_photos_user')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_qc_photos');
    }
};
