<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A document the integrator cancelled or refused is recorded with its date, reason and who said so, the integrator's last answer
 * is kept, and the new sale document that replaces a cancelled one points back at it (J-03, ADR-0626). Additive and nullable:
 * every existing document stays as it is.
 * docs/04-database/schema/payments.md.
 */
return new class extends Migration
{
    /** The SQLite rebuild that adds the foreign key switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string INDEX = 'ix_invoices_replaces_invoice';

    private const string FOREIGN_KEY = 'fk_invoices_replaces_invoice';

    private const string CHECK = 'ck_invoices_cancellation_state';

    private const string EXPRESSION = "(cancelled_at IS NULL AND cancellation_source IS NULL) OR (status = 'cancelled' AND cancelled_at IS NOT NULL AND cancellation_source IN ('manual', 'provider'))";

    public function up(): void
    {
        Schema::table('invoices', static function (Blueprint $table): void {
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->string('cancellation_source', 16)->nullable();
            $table->string('provider_state', 64)->nullable();
            $table->dateTime('provider_state_checked_at')->nullable();
            $table->unsignedBigInteger('replaces_invoice_id')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('invoices', 'replaces_invoice_id', 'invoices');
            Schema::table('invoices', static fn (Blueprint $table) => $table->index('replaces_invoice_id', self::INDEX));
            SqliteCheckRebuilder::add('invoices', [self::CHECK => self::EXPRESSION]);

            return;
        }

        Schema::table('invoices', static function (Blueprint $table): void {
            $table->index('replaces_invoice_id', self::INDEX);
            $table->foreign('replaces_invoice_id', self::FOREIGN_KEY)->references('id')->on('invoices')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE invoices ADD CONSTRAINT '.self::CHECK.' CHECK ('.self::EXPRESSION.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('invoices', [self::CHECK]);
            SqliteCheckRebuilder::dropForeignKey('invoices', 'replaces_invoice_id', 'invoices');
            Schema::table('invoices', static fn (Blueprint $table) => $table->dropIndex(self::INDEX));
        } else {
            DB::statement('ALTER TABLE invoices DROP CHECK '.self::CHECK);
            Schema::table('invoices', static function (Blueprint $table): void {
                $table->dropForeign(self::FOREIGN_KEY);
                $table->dropIndex(self::INDEX);
            });
        }

        Schema::table('invoices', static fn (Blueprint $table) => $table->dropColumn(['cancelled_at', 'cancellation_reason', 'cancellation_source', 'provider_state', 'provider_state_checked_at', 'replaces_invoice_id']));
    }
};
