<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per audit log segment copied off the server (DB-04, ADR 0321): which entries it holds, the digest of their content and the
 * digest that chains it to the segment before, so a later change of a copied entry or of a segment shows. Rows are only added.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('audit_archive_segments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('first_activity_id');
            $table->unsignedBigInteger('last_activity_id');
            $table->unsignedInteger('row_count');
            $table->dateTime('oldest_entry_at');
            $table->char('content_sha256', 64)->collation('utf8mb4_0900_bin');
            $table->char('previous_chain_sha256', 64)->nullable()->collation('utf8mb4_0900_bin');
            $table->char('chain_sha256', 64)->collation('utf8mb4_0900_bin');
            $table->string('destinations', 255);
            $table->string('file_name', 120);
            $table->dateTime('created_at');

            $table->unique('public_id', 'uq_audit_archive_segments_public_id');
            $table->unique('last_activity_id', 'uq_audit_archive_segments_last');
            $table->unique('chain_sha256', 'uq_audit_archive_segments_chain');
        }, [
            'ck_audit_archive_segments_range' => 'row_count > 0 AND last_activity_id >= first_activity_id',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_archive_segments');
    }
};
