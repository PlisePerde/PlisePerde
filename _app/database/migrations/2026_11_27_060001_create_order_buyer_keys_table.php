<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-way keys of the e-mail address and the phone number an order was placed with (docs/04-database/schema/cart-orders.md,
 * `order_buyer_keys`), so "first purchase" can be answered for a guest (KMP-19) without keeping the contact itself. The migration
 * only creates the table: the keys are an HMAC with the application key, so the back-fill of existing orders is the repeatable
 * command `orders:backfill-buyer-keys`, and this file never calls application services (ADR 0080).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_buyer_keys', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('kind', 8);
            $table->char('key_hash', 64);
            $table->dateTime('created_at');

            $table->unique(['order_id', 'kind'], 'uq_order_buyer_keys_order_kind');
            $table->index('key_hash', 'ix_order_buyer_keys_hash');
            $table->foreign('order_id', 'fk_order_buyer_keys_order')->references('id')->on('orders')->cascadeOnDelete();
        }, [
            'ck_order_buyer_keys_kind' => "kind in ('email', 'phone')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_buyer_keys');
    }
};
