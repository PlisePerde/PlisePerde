<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The integrator's PDF (or the one uploaded for a manually cut document) is kept on the private disk and the row keeps its
 * path (DOK-28, DOK-32); it replaces the planned `pdf_media_id`, because an invoice must not sit in the public media library.
 * `failure_alerted_at` marks that the staff were told about a failing document, so one failure means one alert.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->string('pdf_path', 255)->nullable()->after('emailed_at');
            $table->dateTime('failure_alerted_at')->nullable()->after('last_error');
            $table->unique('pdf_path', 'uq_invoices_pdf_path');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropUnique('uq_invoices_pdf_path');
            $table->dropColumn(['pdf_path', 'failure_alerted_at']);
        });
    }
};
