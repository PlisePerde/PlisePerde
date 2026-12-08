<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frequently asked questions as a source of their own (PNL-01-0132, ICR-19, ADR-0622): one question with its answer per language,
 * shown on the FAQ page and written into its FAQPage markup from the same rows. docs/04-database/schema/content.md (faqs).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_faqs_public_id');
            $table->index(['is_active', 'sort_order'], 'ix_faqs_active_sort');
        }, [
            'ck_faqs_is_active' => 'is_active IN (0, 1)',
            'ck_faqs_sort_order' => 'sort_order >= 0',
        ]);

        CheckedTable::create('faq_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('faq_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('question', 300);
            $table->text('answer');
            $table->boolean('is_ready')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['faq_id', 'locale'], 'uq_faq_translations_faq_locale');
            $table->foreign('faq_id', 'fk_faq_translations_faq')->references('id')->on('faqs')->cascadeOnDelete();
            $table->foreign('locale', 'fk_faq_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
            'ck_faq_translations_is_ready' => 'is_ready IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_translations');
        Schema::dropIfExists('faqs');
    }
};
