<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * data-retention.md §2: once a manual refund is paid out and its retention period has passed, `payee_iban` is set to NULL and only the
 * last four digits stay. The old CHECK `(method = 'manual_bank_transfer') = (payee_iban IS NOT NULL)` would reject that UPDATE, so a
 * completed manual refund (`manual_completed_at` set) may have no IBAN while an open one still must have it. MySQL swaps the CHECK
 * with DROP CHECK / ADD CONSTRAINT; SQLite cannot alter a CHECK, so the table is rebuilt.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string PURGEABLE = "(method = 'manual_bank_transfer') = (payee_iban IS NOT NULL OR manual_completed_at IS NOT NULL)";

    private const string STRICT = "(method = 'manual_bank_transfer') = (payee_iban IS NOT NULL)";

    private const string REASONS = "reason_code IN ('return','cancellation','duplicate_capture','late_payment_compensation','goodwill','measurement_adjustment')";

    public function up(): void
    {
        $this->swap(self::PURGEABLE);
    }

    public function down(): void
    {
        $this->swap(self::STRICT);
    }

    private function swap(string $ibanCheck): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE refunds DROP CHECK ck_refunds_manual_iban');
            DB::statement('ALTER TABLE refunds ADD CONSTRAINT ck_refunds_manual_iban CHECK ('.$ibanCheck.')');

            return;
        }

        Schema::disableForeignKeyConstraints();
        DB::statement('CREATE TABLE refunds_copy AS SELECT * FROM refunds');
        Schema::drop('refunds');

        CheckedTable::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('return_id')->nullable();
            $table->unsignedBigInteger('capture_operation_id');
            $table->unsignedBigInteger('refund_operation_id');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('amount_minor');
            $table->bigInteger('shipping_refund_minor')->default(0);
            $table->bigInteger('shipping_tax_refund_minor')->default(0);
            $table->string('reason_code', 32);
            $table->string('method', 32);
            $table->string('payee_name', 255)->nullable();
            $table->text('payee_iban')->nullable();
            $table->char('payee_iban_last4', 4)->nullable();
            $table->dateTime('manual_completed_at')->nullable();
            $table->unsignedBigInteger('manual_proof_media_id')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique('public_id', 'uq_refunds_public_id');
            $table->unique('refund_operation_id', 'uq_refunds_operation');
            $table->index('capture_operation_id', 'ix_refunds_capture');
            $table->foreign(['order_id', 'currency_code'], 'fk_refunds_order')->references(['id', 'currency_code'])->on('orders')->restrictOnDelete();
            $table->foreign('capture_operation_id', 'fk_refunds_capture')->references('id')->on('payment_operations')->restrictOnDelete();
            $table->foreign('refund_operation_id', 'fk_refunds_refund')->references('id')->on('payment_operations')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_refunds_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_refunds_amount' => 'amount_minor > 0',
            'ck_refunds_shipping_tax' => 'shipping_tax_refund_minor <= shipping_refund_minor',
            'ck_refunds_reason' => self::REASONS,
            'ck_refunds_method' => "method IN ('provider_api','manual_bank_transfer')",
            'ck_refunds_manual_iban' => $ibanCheck,
        ]);

        $columns = implode(', ', array_intersect(Schema::getColumnListing('refunds'), Schema::getColumnListing('refunds_copy')));
        DB::statement("INSERT INTO refunds ({$columns}) SELECT {$columns} FROM refunds_copy");
        Schema::drop('refunds_copy');
        Schema::enableForeignKeyConstraints();
    }
};
