<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notes, calls and meetings on a corporate project request, each with an optional next step and its day (AA-01). A note is
 * never edited; only the closing of its next step is written later. Personal data.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        CheckedTable::create('project_request_notes', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('project_request_id');
            $table->string('kind', 16)->collation('utf8mb4_0900_bin');
            $table->string('body', 2000);
            $table->dateTime('contacted_at');
            $table->date('follow_up_on')->nullable();
            $table->string('follow_up_text', 300)->nullable();
            $table->dateTime('done_at')->nullable();
            $table->unsignedBigInteger('done_by_user_id')->nullable();
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->dateTime('created_at');

            $table->index(['project_request_id', 'contacted_at'], 'ix_project_notes_request');
            $table->index(['done_at', 'follow_up_on'], 'ix_project_notes_follow_up');
            $table->foreign('project_request_id', 'fk_project_notes_request')->references('id')->on('project_requests')->cascadeOnDelete();
            $table->foreign('author_user_id', 'fk_project_notes_author')->references('id')->on('users')->nullOnDelete();
            $table->foreign('done_by_user_id', 'fk_project_notes_done_by')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_project_notes_kind' => "kind IN ('note', 'call', 'meeting', 'email', 'visit')",
            'ck_project_notes_follow_up_text' => 'follow_up_text IS NULL OR follow_up_on IS NOT NULL',
            'ck_project_notes_done' => 'done_at IS NULL OR follow_up_on IS NOT NULL',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('project_request_notes');
    }
};
