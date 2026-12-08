<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Verified product reviews (docs/04-database/schema/customers.md `reviews`, YRM-01…YRM-20). One review per order line;
 * only approved ones are public and only they feed the rating summary. Photos join with the media step.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('rating');
            $table->string('title', 150)->nullable();
            $table->text('body');
            $table->string('author_display_name', 100);
            $table->string('status', 32)->default('pending');
            $table->string('reject_reason', 32)->nullable();
            $table->unsignedBigInteger('moderated_by_user_id')->nullable();
            $table->dateTime('moderated_at')->nullable();
            $table->text('admin_reply')->nullable();
            $table->dateTime('admin_replied_at')->nullable();
            $table->unsignedInteger('helpful_count')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_reviews_public_id');
            $table->unique('order_item_id', 'uq_reviews_order_item');
            $table->index(['product_id', 'status', 'created_at'], 'ix_reviews_product_status');
            $table->foreign('product_id', 'fk_reviews_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign(['order_id', 'order_item_id'], 'fk_reviews_order_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
            $table->foreign('user_id', 'fk_reviews_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('locale', 'fk_reviews_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('moderated_by_user_id', 'fk_reviews_moderator')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_reviews_rating' => 'rating BETWEEN 1 AND 5',
            'ck_reviews_status' => "status IN ('pending','approved','rejected','hidden')",
            'ck_reviews_reject' => "status <> 'rejected' OR reject_reason IN ('personal_data','offensive','off_topic','spam')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
