<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Reference\BlogPagesSeeder;
use Database\Seeders\Reference\BrandPagesSeeder;
use Database\Seeders\Reference\CatalogPagesSeeder;
use Database\Seeders\Reference\CatalogSeriesSeeder;
use Database\Seeders\Reference\ComparisonPagesSeeder;
use Database\Seeders\Reference\ContentPagesSeeder;
use Database\Seeders\Reference\CorporatePagesSeeder;
use Database\Seeders\Reference\CurrencySeeder;
use Database\Seeders\Reference\GeographySeeder;
use Database\Seeders\Reference\ImprintPlaceholderSeeder;
use Database\Seeders\Reference\InfoPagesSeeder;
use Database\Seeders\Reference\LegalDocumentSeeder;
use Database\Seeders\Reference\LocaleSeeder;
use Database\Seeders\Reference\MountingPagesSeeder;
use Database\Seeders\Reference\OldAddressRedirectsSeeder;
use Database\Seeders\Reference\OptionGroupSeeder;
use Database\Seeders\Reference\RoleSeeder;
use Database\Seeders\Reference\SearchSynonymSeeder;
use Database\Seeders\Reference\ServiceOfferingPagesSeeder;
use Database\Seeders\Reference\ServiceRegionPagesSeeder;
use Database\Seeders\Reference\ShippingCarrierSeeder;
use Database\Seeders\Reference\StorePageTextsSeeder;
use Database\Seeders\Reference\SystemPagesSeeder;
use Database\Seeders\Reference\TaxClassSeeder;
use Database\Seeders\Reference\TaxRuleSeeder;
use Database\Seeders\Reference\TopBarSeeder;
use Database\Seeders\Reference\UsageAreaPagesSeeder;
use Database\Seeders\Reference\ZoneSeeder;
use Illuminate\Database\Seeder;

/**
 * The only seeder production runs (SED-11); every step is idempotent.
 */
final class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LocaleSeeder::class,
            CurrencySeeder::class,
            TaxClassSeeder::class,
            ZoneSeeder::class,
            TaxRuleSeeder::class,
            GeographySeeder::class,
            ShippingCarrierSeeder::class,
            OptionGroupSeeder::class,
            RoleSeeder::class,
            LegalDocumentSeeder::class,
            ImprintPlaceholderSeeder::class,
            ContentPagesSeeder::class,
            SystemPagesSeeder::class,
            ComparisonPagesSeeder::class,
            ServiceRegionPagesSeeder::class,
            UsageAreaPagesSeeder::class,
            ServiceOfferingPagesSeeder::class,
            BrandPagesSeeder::class,
            MountingPagesSeeder::class,
            BlogPagesSeeder::class,
            StorePageTextsSeeder::class,
            CatalogPagesSeeder::class,
            CatalogSeriesSeeder::class,
            CorporatePagesSeeder::class,
            InfoPagesSeeder::class,
            SearchSynonymSeeder::class,
            TopBarSeeder::class,
            OldAddressRedirectsSeeder::class,
        ]);
    }
}
