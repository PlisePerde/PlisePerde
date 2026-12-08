<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Removes the full IBAN once the refund record's retention period has passed (`legal.periods.record_retention_years`): from
 * completed manual refunds and from any account a customer typed on a return that was settled long ago. The last four digits
 * stay as the payment evidence.
 */
final readonly class RefundAccountPurger
{
    public function __construct(private AuditLogger $audit) {}

    public function purge(): int
    {
        $before = now()->subYears(config()->integer('legal.periods.record_retention_years'));
        $refunds = DB::table('refunds')->whereNotNull('payee_iban')->whereNotNull('manual_completed_at')->where('manual_completed_at', '<', $before)->update(['payee_iban' => null]);
        $returns = DB::table('returns')->whereNotNull('refund_account_iban')->where('refund_account_submitted_at', '<', $before)->update(['refund_account_iban' => null, 'updated_at' => now()]);

        if ($refunds + $returns > 0) {
            $this->audit->record('privacy', 'refund_accounts_purged', 'Refund IBANs purged after the retention period', ['refunds' => $refunds, 'returns' => $returns]);
        }

        return $refunds + $returns;
    }
}
