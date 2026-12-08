<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Carts for guests and members (docs/04-database/schema/cart-orders.md, SCO-01…SCO-02). promotion_code_id gets its FK with the marketing tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('guest_token_hash', 64)->collation('utf8mb4_0900_bin')->nullable();
            $table->unsignedBigInteger('zone_id');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('status', 32)->default('active');
            $table->unsignedInteger('version')->default(1);
            $table->text('customer_note')->nullable();
            $table->unsignedBigInteger('promotion_code_id')->nullable();
            $table->unsignedBigInteger('merged_into_cart_id')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_carts_public_id');
            $table->unique('guest_token_hash', 'uq_carts_guest_token');
            $table->index(['user_id', 'status'], 'ix_carts_user_status');
            $table->index('expires_at', 'ix_carts_expires');
            $table->foreign('user_id', 'fk_carts_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('zone_id', 'fk_carts_zone')->references('id')->on('zones')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_carts_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('locale', 'fk_carts_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('merged_into_cart_id', 'fk_carts_merged_into')->references('id')->on('carts')->restrictOnDelete();
        }, [
            'ck_carts_owner' => 'user_id IS NOT NULL OR guest_token_hash IS NOT NULL',
            'ck_carts_status' => "status IN ('active', 'checking_out', 'converted', 'merged', 'expired')",
            'ck_carts_version' => 'version >= 1',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
