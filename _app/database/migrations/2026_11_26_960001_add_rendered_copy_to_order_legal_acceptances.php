<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The filled legal text is kept as an immutable copy with the acceptance (YSL-20): the HTML at order time, and the path and
 * hash of the PDF made from exactly that HTML. Rows from before this change keep only the hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_legal_acceptances', function (Blueprint $table): void {
            $table->mediumText('rendered_html')->nullable();
            $table->string('rendered_pdf_path', 255)->nullable();
            $table->char('rendered_pdf_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_legal_acceptances', function (Blueprint $table): void {
            $table->dropColumn(['rendered_html', 'rendered_pdf_path', 'rendered_pdf_hash']);
        });
    }
};
