<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photos attached to a product review (docs/03-domain/reviews-qa.md YRM-09, YRM-10). Files live on the private disk and are
 * served only through the gated photo endpoint; a review is never deleted, so the photos are kept with it (RESTRICT).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('review_photos', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('review_id');
            $table->string('path', 255);
            $table->unsignedTinyInteger('position');
            $table->dateTime('created_at');

            $table->unique('public_id', 'uq_review_photos_public_id');
            $table->unique(['review_id', 'position'], 'uq_review_photos_position');
            $table->foreign('review_id', 'fk_review_photos_review')->references('id')->on('reviews')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_photos');
    }
};
