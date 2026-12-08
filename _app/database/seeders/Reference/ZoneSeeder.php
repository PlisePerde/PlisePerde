<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\Country;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Locale;

/**
 * Selling zones (seeding.md): Turkey active; EU and US start closed until their VAT mode is decided (Q-15).
 * The countries sold to (Turkey, the 27 EU members, the United States) and the zone names are inserted when missing, with the
 * country names of ICU in the five languages; admin changes are never overwritten.
 */
final class ZoneSeeder extends Seeder
{
    /** The 27 member states of the European Union. */
    private const array EU_MEMBERS = ['AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU', 'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK'];

    /**
     * ISO 3166-1 alpha-3 and calling code of every country the shop sells to; the names come from ICU.
     *
     * @var array<string, array{string, string}>
     */
    private const array COUNTRIES = [
        'TR' => ['TUR', '90'], 'US' => ['USA', '1'],
        'AT' => ['AUT', '43'], 'BE' => ['BEL', '32'], 'BG' => ['BGR', '359'], 'CY' => ['CYP', '357'], 'CZ' => ['CZE', '420'], 'DE' => ['DEU', '49'], 'DK' => ['DNK', '45'],
        'EE' => ['EST', '372'], 'ES' => ['ESP', '34'], 'FI' => ['FIN', '358'], 'FR' => ['FRA', '33'], 'GR' => ['GRC', '30'], 'HR' => ['HRV', '385'], 'HU' => ['HUN', '36'],
        'IE' => ['IRL', '353'], 'IT' => ['ITA', '39'], 'LT' => ['LTU', '370'], 'LU' => ['LUX', '352'], 'LV' => ['LVA', '371'], 'MT' => ['MLT', '356'], 'NL' => ['NLD', '31'],
        'PL' => ['POL', '48'], 'PT' => ['PRT', '351'], 'RO' => ['ROU', '40'], 'SE' => ['SWE', '46'], 'SI' => ['SVN', '386'], 'SK' => ['SVK', '421'],
    ];

    private const array LOCALES = ['tr', 'en', 'de', 'fr', 'nl'];

    /**
     * @var array<string, array{currency: string, tax_mode: string|null, active: bool, includes_tax: bool, names: array<string, string>, countries: list<string>}>
     */
    private const array ZONES = [
        'tr' => ['currency' => 'TRY', 'tax_mode' => 'domestic', 'active' => true, 'includes_tax' => true, 'names' => ['tr' => 'Türkiye', 'en' => 'Turkey', 'de' => 'Türkei', 'fr' => 'Turquie', 'nl' => 'Turkije'], 'countries' => ['TR']],
        'eu' => ['currency' => 'EUR', 'tax_mode' => null, 'active' => false, 'includes_tax' => false, 'names' => ['tr' => 'Avrupa Birliği', 'en' => 'European Union', 'de' => 'Europäische Union', 'fr' => 'Union européenne', 'nl' => 'Europese Unie'], 'countries' => self::EU_MEMBERS],
        'us' => ['currency' => 'USD', 'tax_mode' => null, 'active' => false, 'includes_tax' => false, 'names' => ['tr' => 'Amerika Birleşik Devletleri', 'en' => 'United States', 'de' => 'Vereinigte Staaten', 'fr' => 'États-Unis', 'nl' => 'Verenigde Staten'], 'countries' => ['US']],
    ];

    public function run(): void
    {
        $this->call([LocaleSeeder::class, CurrencySeeder::class]);

        foreach (self::COUNTRIES as $code => [$iso3, $phone]) {
            if (Country::query()->where('code', $code)->exists()) {
                continue;
            }

            // A country and its names are written together, so an interrupted run never leaves one without the other.
            DB::transaction(static function () use ($code, $iso3, $phone): void {
                Country::query()->create(['code' => $code, 'iso3' => $iso3, 'phone_country_code' => $phone, 'is_active' => true, 'address_format_key' => $code === 'TR' ? 'tr' : 'generic', 'sort_order' => 0]);

                foreach (self::LOCALES as $locale) {
                    DB::table('country_translations')->insert(['country_code' => $code, 'locale' => $locale, 'name' => Locale::getDisplayRegion('-'.$code, $locale)]);
                }
            });
        }

        $order = 0;

        foreach (self::ZONES as $key => $data) {
            $order++;

            if (Zone::query()->where('code_key', $key)->exists()) {
                continue;
            }

            DB::transaction(static function () use ($key, $data, $order): void {
                $zone = Zone::query()->create(['code_key' => $key, 'currency_code' => $data['currency'], 'tax_mode' => $data['tax_mode'], 'prices_include_tax' => $data['includes_tax'], 'is_active' => $data['active'], 'sort_order' => $order]);

                foreach ($data['names'] as $locale => $name) {
                    DB::table('zone_translations')->insert(['zone_id' => $zone->id, 'locale' => $locale, 'name' => $name]);
                }

                foreach ($data['countries'] as $country) {
                    DB::table('zone_countries')->insert(['zone_id' => $zone->id, 'country_code' => $country]);
                }
            });
        }
    }
}
