<?php

declare(strict_types=1);

use App\Services\Database\ImmutableRowTrigger;
use Illuminate\Database\Migrations\Migration;

/**
 * C-004 (SONKONTROL): a cut sale or credit document keeps its amounts, currency and links in the database itself. The application
 * never edits them (an issued row only moves on to `cancelled` or gains a PDF path, an e-mail stamp or a provider state), so a stray
 * query or a console session can no longer rewrite what the tax authority already has, and an issued or cancelled document cannot be
 * deleted. Pending and failed documents stay editable and removable. The wider status-history and audit-log guards need the tests
 * that move history timestamps to change first; see the Tur 4 security report.
 */
return new class extends Migration
{
    private const array FROZEN = ['order_id', 'kind', 'related_invoice_id', 'operation_key', 'currency_code', 'total_minor', 'tax_minor'];

    private const string CUT = "OLD.status IN ('issued', 'cancelled')";

    public function up(): void
    {
        ImmutableRowTrigger::create('invoices', self::CUT.' AND '.ImmutableRowTrigger::anyChanged(self::FROZEN), guardedDeleteCondition: self::CUT);
    }

    public function down(): void
    {
        ImmutableRowTrigger::drop('invoices');
    }
};
