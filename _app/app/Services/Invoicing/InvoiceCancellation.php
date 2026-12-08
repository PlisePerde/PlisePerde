<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records that an issued document was cancelled or refused outside the shop, by staff (`manual`) or by the integrator's own answer
 * (`provider`, J-03). The row keeps its number and issue date as history and gains the day, the reason and who said so; the audit
 * log repeats them.
 */
final readonly class InvoiceCancellation
{
    public const string BY_STAFF = 'manual';

    public const string BY_PROVIDER = 'provider';

    public function __construct(private AuditLogger $audit) {}

    /**
     * @return bool false when the document is not (or no longer) an issued one
     */
    public function record(Invoice $invoice, string $cancelledOn, string $reason, ?User $actor, string $source = self::BY_STAFF): bool
    {
        if (trim($reason) === '') {
            return false;
        }

        return DB::transaction(function () use ($invoice, $cancelledOn, $reason, $actor, $source): bool {
            $changed = DB::table('invoices')->where('id', $invoice->id)->where('status', InvoiceStatus::Issued->value)->update([
                'status' => InvoiceStatus::Cancelled->value, 'cancelled_at' => Carbon::parse($cancelledOn, 'UTC')->startOfDay(), 'cancellation_reason' => mb_substr(trim($reason), 0, 500), 'cancellation_source' => $source, 'updated_at' => now(),
            ]);

            if ($changed !== 1) {
                return false;
            }

            $this->audit->record('invoice', 'marked_cancelled', 'Invoice recorded as cancelled', ['document_number' => $invoice->document_number, 'cancelled_on' => $cancelledOn, 'reason' => trim($reason), 'source' => $source], $invoice, $actor);

            return true;
        });
    }
}
