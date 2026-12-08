<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\TaxClass;
use App\Models\Zone;
use App\Models\ZoneTaxRule;
use Illuminate\Database\Seeder;

/**
 * Turkish VAT rates from `database/seeders/data/tr_tax_rates.php` (SED-08). Only the `tr` zone is seeded: the EU and US rates wait for
 * their tax mode decision (Q-15). A rule that already exists for the same class and start date is left as the administrator edited it.
 */
final class TaxRuleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([TaxClassSeeder::class, ZoneSeeder::class]);

        $data = require database_path('seeders/data/tr_tax_rates.php');
        $zone = Zone::query()->where('code_key', 'tr')->firstOrFail();

        foreach ($data['rates'] as $code => [$numerator, $denominator]) {
            $class = TaxClass::query()->where('code_key', $code)->firstOrFail();

            ZoneTaxRule::query()->firstOrCreate(
                ['zone_id' => $zone->id, 'tax_class_id' => $class->id, 'valid_from' => $data['valid_from']],
                ['tax_code' => 'vat', 'rate_numerator' => $numerator, 'rate_denominator' => $denominator],
            );
        }
    }
}
