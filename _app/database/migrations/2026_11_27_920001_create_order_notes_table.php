<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff notes on an order; `internal` notes never reach the customer (docs/04-database/schema/cart-orders.md, SPR-31).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_notes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->string('visibility', 32)->default('internal');
            $table->text('body');
            $table->dateTime('created_at');

            $table->index(['order_id', 'created_at', 'id'], 'ix_on_order_time');
            $table->foreign('order_id', 'fk_on_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('author_user_id', 'fk_on_author')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_on_visibility' => "visibility IN ('internal','customer')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notes');
    }
};
