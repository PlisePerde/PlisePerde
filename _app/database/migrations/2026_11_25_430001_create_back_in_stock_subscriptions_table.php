<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Tell me when it is back" subscriptions (docs/04-database/schema/marketing.md, SMK-13; docs/03-domain/automations.md OTM-18…OTM-27).
 * `active_key` is filled only while the subscription is open, so one recipient has one open subscription per configuration;
 * a closed one never blocks a new one. Tokens are stored as SHA-256 digests only.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('back_in_stock_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26);
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('channel', 32);
            $table->string('recipient_key', 254);
            $table->string('locale', 12);
            $table->string('status', 32);
            $table->string('active_key', 400)->nullable();
            $table->char('confirm_token_hash', 64)->nullable();
            $table->char('cancel_token_hash', 64);
            $table->json('configuration');
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->string('closed_reason', 64)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique('public_id', 'uq_bis_public_id');
            $table->unique('active_key', 'uq_bis_active_key');
            $table->unique('cancel_token_hash', 'uq_bis_cancel_token');
            $table->index(['status', 'id'], 'ix_bis_status_id');
            $table->index('user_id', 'ix_bis_user');
            $table->foreign('product_id', 'fk_bis_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('variant_id', 'fk_bis_variant')->references('id')->on('product_variants')->restrictOnDelete();
            $table->foreign('user_id', 'fk_bis_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bis_channel' => "channel IN ('email')",
            'ck_bis_status' => "status IN ('pending_confirmation','active','notified','cancelled')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('back_in_stock_subscriptions');
    }
};
