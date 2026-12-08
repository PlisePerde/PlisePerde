<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Exceptions\Regions\TaxRuleException;
use Illuminate\Support\Facades\DB;

/**
 * Rates of one zone, tax class and code never overlap in time (BLG-21). A rate is valid from its start date up to, but not
 * including, its end date; an empty end date is open-ended. [a, b) and [c, d) overlap exactly when a < d and c < b.
 */
final readonly class TaxRuleGuard
{
    public function assertNoOverlap(int $zoneId, int $taxClassId, string $taxCode, string $validFrom, ?string $validUntil, ?int $ignoreId = null): void
    {
        if ($validUntil !== null && $validUntil <= $validFrom) {
            throw TaxRuleException::invalidPeriod();
        }

        $overlaps = DB::table('zone_tax_rules')->where('zone_id', $zoneId)->where('tax_class_id', $taxClassId)->where('tax_code', $taxCode)
            ->when($ignoreId !== null, static fn ($query) => $query->where('id', '!=', $ignoreId))
            // Compared as days: a stored midnight time must not make "ends on the day the next one starts" look like an overlap.
            ->when($validUntil !== null, static fn ($query) => $query->whereDate('valid_from', '<', substr((string) $validUntil, 0, 10)))
            ->where(static function ($query) use ($validFrom): void {
                $query->whereNull('valid_until')->orWhereDate('valid_until', '>', substr($validFrom, 0, 10));
            })
            ->exists();

        if ($overlaps) {
            throw TaxRuleException::overlap();
        }
    }
}
