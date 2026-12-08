<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The corporate project request module is gone (ADR-0714): its four tables are dropped for good and the archive's type and subject
 * checks no longer list the project quote; `down()` cannot bring the requests back. The rows, files and permissions go in the data
 * step `2026_12_08_P000_delete_project_request_data.php`, which runs first.
 *
 * Contract step: 2026_12_06_T037_add_user_id_to_project_requests.php
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** @var list<string> the migrations that created the project request tables, in order */
    private const array REQUEST_MIGRATIONS = [
        '2026_11_25_530001_create_project_request_tables',
        '2026_11_27_986102_create_project_request_measurements_table',
        '2026_11_29_190001_create_project_request_notes_table',
        '2026_12_06_T037_add_user_id_to_project_requests',
    ];

    private const array CHECKS = [
        'ck_generated_documents_type' => "type IN ('order_confirmation','warranty_certificate','delivery_receipt','quote')",
        'ck_generated_documents_subject' => "documentable_type IN ('order','appointment','quote')",
    ];

    private const array OLD_CHECKS = [
        'ck_generated_documents_type' => "type IN ('order_confirmation','warranty_certificate','delivery_receipt','quote','project_quote')",
        'ck_generated_documents_subject' => "documentable_type IN ('order','appointment','quote','project_request')",
    ];

    public function up(): void
    {
        $this->replaceChecks(self::CHECKS);

        Schema::dropIfExists('project_request_notes');
        Schema::dropIfExists('project_request_measurements');
        Schema::dropIfExists('project_request_files');
        Schema::dropIfExists('project_requests');
    }

    public function down(): void
    {
        $this->replaceChecks(self::OLD_CHECKS);

        // The original migrations bring back the empty tables so the chain rolls back on a development database.
        foreach (self::REQUEST_MIGRATIONS as $file) {
            (require database_path('migrations/'.$file.'.php'))->up();
        }
    }

    /**
     * @param  array<string, string>  $checks
     */
    private function replaceChecks(array $checks): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('generated_documents', array_keys($checks));
            SqliteCheckRebuilder::add('generated_documents', $checks);

            return;
        }

        foreach ($checks as $name => $rule) {
            DB::statement('ALTER TABLE generated_documents DROP CHECK '.$name);
            DB::statement('ALTER TABLE generated_documents ADD CONSTRAINT '.$name.' CHECK ('.$rule.')');
        }
    }
};
