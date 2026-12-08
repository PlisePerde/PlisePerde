<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Record of every AI text generation (docs/04-database/schema/content.md §6, ICR-63). No prompt, no key and no customer data is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('ai_generations', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('content_type', 32);
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('provider', 32);
            $table->string('model', 64)->nullable();
            $table->string('topic', 150)->nullable();
            $table->string('instruction', 1000)->nullable();
            $table->mediumText('output');
            $table->json('warnings')->nullable();
            $table->string('status', 16)->default('generated');
            $table->dateTime('applied_at')->nullable();
            $table->string('applied_to', 64)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique('public_id', 'uq_ai_generations_public');
            $table->index(['user_id', 'created_at'], 'ix_ai_generations_user');
            $table->foreign('user_id', 'fk_ai_generations_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('locale', 'fk_ai_generations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
            'ck_ai_generations_status' => "status in ('generated', 'applied')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generations');
    }
};
