<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Store (experience) reviews, one per order (docs/04-database/schema/customers.md `store_reviews`, YRM-30…YRM-34). They are
 * shown on the site and never written into any schema.org markup (YRM-33).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('store_reviews', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('rating');
            $table->unsignedTinyInteger('delivery_rating')->nullable();
            $table->unsignedTinyInteger('communication_rating')->nullable();
            $table->unsignedTinyInteger('installation_rating')->nullable();
            $table->text('body')->nullable();
            $table->string('author_display_name', 100);
            $table->string('status', 32)->default('pending');
            $table->unsignedBigInteger('moderated_by_user_id')->nullable();
            $table->dateTime('moderated_at')->nullable();
            $table->text('admin_reply')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_store_reviews_public_id');
            $table->unique('order_id', 'uq_store_reviews_order');
            $table->index(['status', 'id'], 'ix_store_reviews_status');
            $table->foreign('order_id', 'fk_store_reviews_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('user_id', 'fk_store_reviews_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('locale', 'fk_store_reviews_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('moderated_by_user_id', 'fk_store_reviews_moderator')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_store_reviews_status' => "status IN ('pending','approved','rejected','hidden')",
            'ck_store_reviews_rating' => 'rating BETWEEN 1 AND 5',
            'ck_store_reviews_sub' => '(delivery_rating IS NULL OR delivery_rating BETWEEN 1 AND 5) AND (communication_rating IS NULL OR communication_rating BETWEEN 1 AND 5) AND (installation_rating IS NULL OR installation_rating BETWEEN 1 AND 5)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('store_reviews');
    }
};
