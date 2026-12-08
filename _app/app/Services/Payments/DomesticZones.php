<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\TaxMode;
use Illuminate\Support\Facades\DB;

/**
 * Whether a region is the home market (`zones.tax_mode = domestic`): card payment and cash on delivery are offered only there
 * (ODM-35, personas.md).
 */
final class DomesticZones
{
    public function isDomestic(int $zoneId): bool
    {
        return DB::table('zones')->where('id', $zoneId)->where('tax_mode', TaxMode::Domestic->value)->exists();
    }
}
