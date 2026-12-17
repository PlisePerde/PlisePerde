<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Database\Seeders\Reference\RoleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Questions visitors send from the FAQ search when no answer fits (spec 097, docs/04-database/schema/content.md `faq_questions`).
 * The asker's name and e-mail are personal data: the e-mail only carries the answer, is never shown on the site, and is emptied
 * when a member with that verified address erases the account. Nothing is
 * public by itself; a moderator may copy a question and its answer into the FAQ list of a page (`seo.{locale}.faq`), which is the
 * only place questions are shown (AGENTS rule 17). The panel permissions of the new subject are added for the staff roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('faq_questions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('asker_name', 100);
            // Emptied when the asker's account is erased (PublicAuthorAnonymizer); the answer then has nowhere to go.
            $table->string('asker_email', 254)->nullable();
            $table->text('question');
            $table->string('asked_on', 2048)->nullable();
            $table->text('answer')->nullable();
            $table->unsignedBigInteger('answered_by_user_id')->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('listed_on', 64)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_faq_questions_public_id');
            $table->index(['status', 'id'], 'ix_faq_questions_status');
            $table->foreign('locale', 'fk_faq_questions_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('answered_by_user_id', 'fk_faq_questions_answerer')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_faq_questions_status' => "status IN ('pending','answered','rejected')",
            'ck_faq_questions_answered' => "status <> 'answered' OR answer IS NOT NULL",
        ]);

        (new RoleSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('faq_questions');
    }
};
