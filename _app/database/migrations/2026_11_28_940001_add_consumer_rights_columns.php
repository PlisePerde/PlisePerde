<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Evidence the consumer rights of an order rest on: the separate consent to a delivery beyond the longest time to deliver, the day
 * the buyer was told the order cannot be performed, who pays import charges abroad, the buyer's proof that a withdrawn parcel
 * is on its way and the reason for paying a refund to a name that is not the buyer's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dateTime('late_delivery_accepted_at')->nullable();
            $table->unsignedSmallInteger('late_delivery_limit_days')->nullable();
            $table->text('late_delivery_consent_text')->nullable();
            $table->dateTime('cannot_fulfil_notified_at')->nullable();
            $column = $table->string('import_charges_payer', 16)->nullable();

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $column->collation('utf8mb4_0900_bin');
            }
        });
        Schema::table('returns', function (Blueprint $table): void {
            $table->dateTime('shipment_proof_at')->nullable();
            $table->string('shipment_proof_reference', 128)->nullable();
            $table->unsignedBigInteger('shipment_proof_by_user_id')->nullable();
        });
        Schema::table('refunds', function (Blueprint $table): void {
            $table->string('payee_override_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('refunds', static fn (Blueprint $table) => $table->dropColumn('payee_override_reason'));
        Schema::table('returns', static fn (Blueprint $table) => $table->dropColumn(['shipment_proof_at', 'shipment_proof_reference', 'shipment_proof_by_user_id']));
        Schema::table('orders', static fn (Blueprint $table) => $table->dropColumn(['late_delivery_accepted_at', 'late_delivery_limit_days', 'late_delivery_consent_text', 'cannot_fulfil_notified_at', 'import_charges_payer']));
    }
};
