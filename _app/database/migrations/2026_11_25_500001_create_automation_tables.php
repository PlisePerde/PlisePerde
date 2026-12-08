<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Automation step ledger and abandoned checkouts (docs/04-database/schema/marketing.md §5, docs/03-domain/automations.md
 * OTM-30…40). A step is identified by its dedupe key, so a repeated scheduler run can never send it twice (OTM-04).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('abandoned_checkouts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cart_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('contact_email', 254)->nullable();
            $table->string('contact_phone', 16)->nullable();
            $table->string('checkout_step', 32);
            $table->dateTime('last_activity_at');
            $table->char('recovery_token_hash', 64);
            $table->unsignedBigInteger('recovery_promotion_code_id')->nullable();
            $table->string('status', 32)->default('open');
            $table->unsignedBigInteger('recovered_order_id')->nullable();
            $table->dateTime('recovery_clicked_at')->nullable();
            $table->datetimes();

            $table->unique('cart_id', 'uq_abandoned_checkouts_cart');
            $table->unique('recovery_token_hash', 'uq_abandoned_checkouts_token');
            $table->index(['status', 'last_activity_at'], 'ix_abandoned_checkouts_due');
            $table->foreign('cart_id', 'fk_abandoned_checkouts_cart')->references('id')->on('carts')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_abandoned_checkouts_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('recovery_promotion_code_id', 'fk_abandoned_checkouts_code')->references('id')->on('promotion_codes')->nullOnDelete();
            $table->foreign('recovered_order_id', 'fk_abandoned_checkouts_order')->references('id')->on('orders')->nullOnDelete();
        }, [
            'ck_abandoned_checkouts_step' => "checkout_step in ('contact', 'address', 'shipping', 'payment')",
            'ck_abandoned_checkouts_status' => "status in ('open', 'recovered', 'expired', 'opted_out')",
        ]);

        CheckedTable::create('automation_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('automation_key', 64);
            $table->unsignedTinyInteger('step_no');
            $table->string('dedupe_key', 160);
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('cart_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('subject_key', 160);
            $table->string('channel', 32);
            $table->string('status', 32);
            $table->string('skip_reason', 32)->nullable();
            $table->dateTime('scheduled_at');
            $table->dateTime('executed_at')->nullable();
            $table->unsignedSmallInteger('attempt_count')->default(0);

            $table->unique('dedupe_key', 'uq_automation_runs_dedupe');
            $table->index(['status', 'scheduled_at', 'id'], 'ix_automation_runs_due');
            $table->foreign('order_id', 'fk_automation_runs_order')->references('id')->on('orders')->nullOnDelete();
            $table->foreign('cart_id', 'fk_automation_runs_cart')->references('id')->on('carts')->nullOnDelete();
            $table->foreign('user_id', 'fk_automation_runs_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_automation_runs_status' => "status in ('scheduled', 'skipped', 'sent', 'failed', 'cancelled')",
        ]);

        Schema::table('message_logs', function (Blueprint $table): void {
            $table->unsignedBigInteger('automation_run_id')->nullable();

            // SQLite would rebuild the table to add the key and lose its CHECK constraints; there the service layer enforces it.
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('automation_run_id', 'fk_message_logs_run')->references('id')->on('automation_runs')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('fk_message_logs_run');
            }

            $table->dropColumn('automation_run_id');
        });
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('abandoned_checkouts');
    }
};
