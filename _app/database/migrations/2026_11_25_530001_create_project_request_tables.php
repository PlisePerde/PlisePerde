<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Corporate project requests from visitors (docs/04-database/schema/customers.md §3, docs/03-domain/b2b.md B2B-42…48).
 * Personal data. Uploaded files live on the private disk; only their path and metadata are kept here.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('project_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_project_requests_public_id');
            $table->string('company_name', 150);
            $table->string('contact_name', 150);
            $table->string('email', 254);
            $table->string('phone', 16);
            $table->string('project_type_key', 64);
            $table->unsignedInteger('window_count')->nullable();
            $table->date('deadline_date')->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 10);
            $table->string('status', 32)->default('new');
            $table->unsignedBigInteger('assigned_user_id')->nullable();
            $table->unsignedBigInteger('converted_user_id')->nullable();
            $table->unsignedBigInteger('quote_id')->nullable();
            $table->dateTime('received_at');
            $table->datetimes();

            $table->index(['status', 'received_at'], 'ix_project_requests_status');
            $table->foreign('assigned_user_id', 'fk_project_requests_assignee')->references('id')->on('users')->nullOnDelete();
            $table->foreign('converted_user_id', 'fk_project_requests_converted')->references('id')->on('users')->nullOnDelete();
            $table->foreign('quote_id', 'fk_project_requests_quote')->references('id')->on('quotes')->nullOnDelete();
        }, [
            'ck_project_requests_status' => "status IN ('new', 'in_review', 'quoted', 'won', 'lost', 'cancelled')",
            'ck_project_requests_type' => "project_type_key IN ('hotel', 'office', 'school', 'hospital', 'residence', 'other')",
            'ck_project_requests_windows' => 'window_count IS NULL OR window_count > 0',
        ]);

        CheckedTable::create('project_request_files', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('project_request_id');
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size_kb');
            $table->datetimes();

            $table->unique('path', 'uq_project_request_files_path');
            $table->foreign('project_request_id', 'fk_project_request_files_request')->references('id')->on('project_requests')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_request_files');
        Schema::dropIfExists('project_requests');
    }
};
