<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The euro and dollar zones go live (14.12.2026, ADR-0806, owner's decision): prices outside Turkey are sold without Turkish VAT (the
 * `exempt` mode, an export), the zones start selling, and the euro zone takes every member state of the European Union (it had Germany, France and
 * the Netherlands). Shipping carriers and payment methods are not a condition of a zone (ADR-0404). A zone the owner has already set up
 * in the panel (a VAT mode chosen, or switched on) is left as it is. Nothing to undo: a zone is switched off in the panel.
 */
return new class extends Migration
{
    private const array EU_COUNTRIES = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE'];

    public function up(): void
    {
        foreach (['eu', 'us'] as $codeKey) {
            DB::table('zones')->where('code_key', $codeKey)->whereNull('tax_mode')->update(['tax_mode' => 'exempt', 'updated_at' => now()]);
            DB::table('zones')->where('code_key', $codeKey)->where('is_active', false)->update(['is_active' => true, 'updated_at' => now()]);
        }

        $euro = DB::table('zones')->where('code_key', 'eu')->value('id');

        foreach (self::EU_COUNTRIES as $country) {
            if ($euro !== null && DB::table('countries')->where('code', $country)->exists() && ! DB::table('zone_countries')->where('country_code', $country)->exists()) {
                DB::table('zone_countries')->insert(['zone_id' => $euro, 'country_code' => $country]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: a zone is switched off in the panel. */
    public function down(): void {}
};
