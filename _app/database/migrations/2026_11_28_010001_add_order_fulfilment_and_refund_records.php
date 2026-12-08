<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Order fulfilment records (package sizes at packing, delivery-date changes, cancellation-request decisions), the amount and date
 * of the bank movement behind a transfer decision (ODM-31), the bank reference and card-fallback reason of manual refunds, and the `overpayment` refund reason for a bank transfer that paid too much (ODM-32).
 * Additive only (docs/04-database/schema/cart-orders.md, payments.md).
 */
return new class extends Migration
{
    /** The SQLite CHECK rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string REASONS = "reason_code IN ('return','cancellation','duplicate_capture','late_payment_compensation','goodwill','measurement_adjustment','overpayment')";

    private const string OLD_REASONS = "reason_code IN ('return','cancellation','duplicate_capture','late_payment_compensation','goodwill','measurement_adjustment')";

    public function up(): void
    {
        CheckedTable::create('order_packages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedSmallInteger('package_no');
            $table->unsignedInteger('length_mm');
            $table->unsignedInteger('width_mm');
            $table->unsignedInteger('height_mm');
            $table->unsignedInteger('weight_g');
            $table->unsignedBigInteger('packed_by_user_id')->nullable();
            $table->dateTime('created_at');

            $table->unique(['order_id', 'package_no'], 'uq_order_packages_no');
            $table->foreign('order_id', 'fk_order_packages_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('packed_by_user_id', 'fk_order_packages_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_order_packages_size' => 'package_no > 0 AND length_mm > 0 AND width_mm > 0 AND height_mm > 0 AND weight_g > 0',
        ]);

        CheckedTable::create('order_delivery_date_changes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->date('previous_date')->nullable();
            $table->date('new_date');
            $table->string('note', 500);
            $table->boolean('notify_customer')->default(false);
            $table->unsignedBigInteger('changed_by_user_id')->nullable();
            $table->dateTime('created_at');

            $table->index(['order_id', 'id'], 'ix_order_delivery_date_changes_order');
            $table->foreign('order_id', 'fk_order_delivery_date_changes_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('changed_by_user_id', 'fk_order_delivery_date_changes_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_order_delivery_date_changes_dates' => 'previous_date <> new_date',
        ]);

        // Plain nullable columns: adding a foreign key to an existing SQLite table would rebuild it and drop its CHECKs.
        Schema::table('order_cancellation_requests', function (Blueprint $table): void {
            $table->string('decision', 16)->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->dateTime('decided_at')->nullable();
        });

        Schema::table('bank_transfer_payments', function (Blueprint $table): void {
            $table->bigInteger('received_minor')->nullable();
            $table->date('received_on')->nullable();
        });

        Schema::table('refunds', function (Blueprint $table): void {
            $table->string('bank_reference', 128)->nullable();
            $table->string('manual_fallback_reason', 500)->nullable();
        });

        $this->swapRefundReasons(self::REASONS);
    }

    public function down(): void
    {
        $this->swapRefundReasons(self::OLD_REASONS);
        Schema::table('refunds', fn (Blueprint $table) => $table->dropColumn(['bank_reference', 'manual_fallback_reason']));
        Schema::table('bank_transfer_payments', fn (Blueprint $table) => $table->dropColumn(['received_minor', 'received_on']));
        Schema::table('order_cancellation_requests', fn (Blueprint $table) => $table->dropColumn(['decision', 'decision_note', 'decided_by_user_id', 'decided_at']));
        Schema::dropIfExists('order_delivery_date_changes');
        Schema::dropIfExists('order_packages');
    }

    private function swapRefundReasons(string $check): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('refunds', ['ck_refunds_reason']);
            SqliteCheckRebuilder::add('refunds', ['ck_refunds_reason' => $check]);

            return;
        }

        DB::statement('ALTER TABLE refunds DROP CHECK ck_refunds_reason');
        DB::statement('ALTER TABLE refunds ADD CONSTRAINT ck_refunds_reason CHECK ('.$check.')');
    }
};
