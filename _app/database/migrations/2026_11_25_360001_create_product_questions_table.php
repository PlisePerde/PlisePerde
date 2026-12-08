<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product questions and answers (docs/04-database/schema/customers.md `product_questions`). A question is public only once a
 * moderator has answered it and published it; the asker's e-mail is personal data and never shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_questions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('asker_email', 254)->nullable();
            $table->string('asker_display_name', 100);
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->text('question');
            $table->text('answer')->nullable();
            $table->unsignedBigInteger('answered_by_user_id')->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->string('status', 32)->default('pending');
            $table->unsignedInteger('helpful_count')->default(0);
            $table->unsignedInteger('unhelpful_count')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_product_questions_public_id');
            $table->index(['product_id', 'status', 'id'], 'ix_product_questions_product');
            $table->foreign('product_id', 'fk_product_questions_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('user_id', 'fk_product_questions_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('locale', 'fk_product_questions_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('answered_by_user_id', 'fk_product_questions_answerer')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_product_questions_status' => "status IN ('pending','answered','published','rejected')",
            'ck_product_questions_asker' => 'user_id IS NOT NULL OR asker_email IS NOT NULL',
            'ck_product_questions_published' => "status <> 'published' OR answer IS NOT NULL",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_questions');
    }
};
