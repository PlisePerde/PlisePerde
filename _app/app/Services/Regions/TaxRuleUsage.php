<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\ZoneTaxRule;
use Illuminate\Support\Facades\DB;

/**
 * Whether a VAT rate can still be withdrawn or corrected: it has not started yet, or nothing that carries a VAT figure (an
 * order) was created since it was entered. Orders keep their own copy of the rate, so a used rule is history.
 */
final class TaxRuleUsage
{
    public function isUnused(ZoneTaxRule $rule): bool
    {
        if ($rule->valid_from->toDateString() > now()->toDateString()) {
            return true;
        }

        $enteredAt = $rule->getAttribute('created_at');

        return $enteredAt !== null
            && ! DB::table('orders')->where('created_at', '>=', $enteredAt)->exists();
    }
}
