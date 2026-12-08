<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Enums\ReconciliationSeverity;

/**
 * The severity class a finding of one check is written with (DF-04). One map in `config/reconciliation.php` serves every writer, so
 * a new check needs one line there and no change in the writers; a check that is not listed counts as a warning.
 */
final class FindingSeverity
{
    public static function for(string $checkKey): ReconciliationSeverity
    {
        $configured = config('reconciliation.severities.'.$checkKey);

        return is_string($configured) ? (ReconciliationSeverity::tryFrom($configured) ?? ReconciliationSeverity::Warning) : ReconciliationSeverity::Warning;
    }
}
