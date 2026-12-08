<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Return handling (docs/03-domain/returns-warranty.md): who pays the return carriage and whether the outbound delivery cost
 * is refunded, each with the reason when staff change the default (IAD-40, IAD-46, IAD-47); the refund account the customer
 * enters (IAD-27 to IAD-30); the shipment reminder (shipment_wait_days); the pick-up visit (IAD-48); the preferred contact
 * channel; the measured size of a wrong-size claim (IAD-08), the decision on a performed service (IAD-41); and the files of
 * a request (photos, replies, damage report, bank receipt; IAD-17, IAD-26, IAD-27).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** @var array<string, string> every check of `returns` as it must stand after this migration (SQLite re-adds them all). */
    private const array RETURN_CHECKS = [
        'ck_returns_status' => "status IN ('requested','under_review','info_requested','approved','rejected','awaiting_shipment','received','inspected','refund_pending','refunded','exchanged','cancelled_by_customer','closed')",
        'ck_returns_reason' => "reason_code IN ('defective','damaged_in_transit','wrong_item','wrong_size','withdrawal')",
        'ck_returns_closed' => "(closed_at IS NOT NULL) = (status = 'closed')",
        'ck_returns_exchange_excess' => 'exchange_excess_minor >= 0',
        'ck_returns_payer' => "return_shipping_payer IS NULL OR return_shipping_payer IN ('seller','customer')",
        'ck_returns_channel' => "contact_channel IS NULL OR contact_channel IN ('email','phone','whatsapp')",
    ];

    /** @var array<string, string> */
    private const array ITEM_CHECKS = [
        'ck_return_items_quantity' => 'quantity > 0',
        'ck_return_items_result' => "inspection_result IS NULL OR inspection_result IN ('resellable','defective','scrap')",
        'ck_return_items_measured' => '(measured_width_mm IS NULL) = (measured_height_mm IS NULL)',
        'ck_return_items_service' => "service_decision IS NULL OR service_decision IN ('refund','keep')",
    ];

    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->string('return_shipping_payer', 16)->nullable();
            $table->string('return_shipping_payer_note', 500)->nullable();
            $table->boolean('refund_outbound_shipping')->nullable();
            $table->string('refund_outbound_shipping_note', 500)->nullable();
            $table->string('refund_account_name', 255)->nullable();
            $table->text('refund_account_iban')->nullable();
            $table->char('refund_account_iban_last4', 4)->nullable();
            $table->dateTime('refund_account_submitted_at')->nullable();
            $table->dateTime('shipment_reminded_at')->nullable();
            $table->string('contact_channel', 16)->nullable();
            $table->unsignedBigInteger('appointment_id')->nullable();
        });
        Schema::table('returns', function (Blueprint $table): void {
            $table->foreign('appointment_id', 'fk_returns_appointment')->references('id')->on('appointments')->nullOnDelete();
        });
        Schema::table('return_items', function (Blueprint $table): void {
            $table->unsignedInteger('measured_width_mm')->nullable();
            $table->unsignedInteger('measured_height_mm')->nullable();
            $table->string('service_decision', 16)->nullable();
            $table->string('service_decision_note', 500)->nullable();
        });

        $this->addChecks('returns', self::RETURN_CHECKS, ['ck_returns_payer', 'ck_returns_channel']);
        $this->addChecks('return_items', self::ITEM_CHECKS, ['ck_return_items_measured', 'ck_return_items_service']);

        CheckedTable::create('return_files', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('return_id');
            $table->string('kind', 32);
            $table->string('path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique('path', 'uq_return_files_path');
            $table->index(['return_id', 'kind', 'id'], 'ix_return_files_return');
            $table->foreign('return_id', 'fk_return_files_return')->references('id')->on('returns')->restrictOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_return_files_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_return_files_kind' => "kind IN ('photo','reply_photo','damage_report','refund_proof')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('return_files');

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('returns', ['ck_returns_payer', 'ck_returns_channel']);
            SqliteCheckRebuilder::drop('return_items', ['ck_return_items_measured', 'ck_return_items_service']);
        } else {
            foreach (['returns' => ['ck_returns_payer', 'ck_returns_channel'], 'return_items' => ['ck_return_items_measured', 'ck_return_items_service']] as $table => $names) {
                foreach ($names as $name) {
                    DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
                }
            }
        }

        Schema::table('returns', function (Blueprint $table): void {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['appointment_id'] : 'fk_returns_appointment');
        });
        Schema::table('returns', function (Blueprint $table): void {
            $table->dropColumn(['return_shipping_payer', 'return_shipping_payer_note', 'refund_outbound_shipping', 'refund_outbound_shipping_note', 'refund_account_name', 'refund_account_iban', 'refund_account_iban_last4', 'refund_account_submitted_at', 'shipment_reminded_at', 'contact_channel', 'appointment_id']);
        });
        Schema::table('return_items', function (Blueprint $table): void {
            $table->dropColumn(['measured_width_mm', 'measured_height_mm', 'service_decision', 'service_decision_note']);
        });

        // Dropping columns on SQLite rebuilds the tables without their checks.
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('returns', array_diff_key(self::RETURN_CHECKS, array_flip(['ck_returns_payer', 'ck_returns_channel'])));
            SqliteCheckRebuilder::add('return_items', array_diff_key(self::ITEM_CHECKS, array_flip(['ck_return_items_measured', 'ck_return_items_service'])));
        }
    }

    /**
     * SQLite gets every check of the table back (adding the foreign key rebuilt it); MySQL kept the old ones and gets the new.
     *
     * @param  array<string, string>  $all
     * @param  list<string>  $new
     */
    private function addChecks(string $table, array $all, array $new): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add($table, $all);

            return;
        }

        foreach ($new as $name) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$all[$name]})");
        }
    }
};
