<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Regions\TaxLine;
use App\Models\Product;
use App\Services\Regions\CountryZones;
use App\Services\Regions\TaxCalculator;
use App\Settings\TaxSettings;
use LogicException;

/**
 * How catalogue amounts are typed (spec 062): without VAT (the default) or with the VAT of the home country in them. The stored
 * numbers are never rewritten; this class only says what they mean. When VAT is included, the net amount is split out of the typed
 * amount at the rate that applies to the product at home (KK-03); everything the engine carries stays net (FYT-36).
 */
final readonly class PriceEntry
{
    public function __construct(private TaxSettings $settings, private TaxCalculator $taxes, private CountryZones $zones) {}

    public function includesTax(): bool
    {
        return $this->settings->prices_include_tax;
    }

    /**
     * The VAT rate of the product in the home country today (its tax class rule, or its override at home).
     *
     * @throws LogicException when the shop has no home zone or no valid home rate (the settings guard prevents this, KK-06)
     */
    public function homeRate(Product $product): TaxLine
    {
        $home = $this->zones->home() ?? throw new LogicException('Prices that include VAT need the zone of the home country.');

        return $this->taxes->forNet(0, $product, $home, now());
    }

    /**
     * The net amount of a typed amount that holds the home VAT.
     */
    public function netOf(int $enteredMinor, TaxLine $homeRate): int
    {
        return $this->taxes->splitGross($enteredMinor, $homeRate)['net'];
    }

    /**
     * The words under every price field of the admin panel (KK-07).
     */
    public function hint(): string
    {
        return (string) __($this->includesTax() ? 'price_entry.hint_included' : 'price_entry.hint_excluded');
    }
}
