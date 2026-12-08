<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Helpful / not helpful" votes on a published question (docs/03-domain/reviews-qa.md YRM-45). The voter key is a digest of
 * the member's public id or of the guest's session, so one voter has one vote per question and no raw identifier is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_question_votes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_question_id');
            $table->char('voter_key', 64);
            $table->boolean('is_helpful');
            $table->dateTime('created_at');

            $table->unique(['product_question_id', 'voter_key'], 'uq_pq_votes_voter');
            $table->foreign('product_question_id', 'fk_pq_votes_question')->references('id')->on('product_questions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_question_votes');
    }
};
