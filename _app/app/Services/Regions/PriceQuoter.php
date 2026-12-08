<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Regions\PriceQuote;
use App\Data\Regions\TaxLine;
use App\Models\FxRate;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Pricing\PriceEntry;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Steps 5 and 6 of the price calculation (VAT, then currency) on top of a PricingService breakdown (FYT-14).
 */
final readonly class PriceQuoter
{
    public function __construct(private BaseCurrency $baseCurrency, private TaxCalculator $taxes, private FxConverter $fx, private PriceEntry $entry) {}

    public function quote(PriceBreakdown $breakdown, Product $product, Zone $zone, CarbonInterface $at, ?FxRate $rate = null, int $marginBasisPoints = 0): PriceQuote
    {
        // A price typed with the home VAT keeps the customer's amount exact where the home rate applies (spec 062, KK-02).
        $homeRate = $breakdown->enteredUnitMinor === null ? null : $this->entry->homeRate($product);
        $tryTax = $this->taxes->forLine($breakdown->unitNetMinor, $breakdown->enteredUnitMinor, $product, $zone, $at, $homeRate);

        if ($zone->currency_code === $this->baseCurrency->code()) {
            return $this->build($this->baseCurrency->code(), $breakdown->unitNetMinor, $tryTax, $tryTax->taxMinor, $breakdown->quantity);
        }

        if (! $rate instanceof FxRate) {
            throw new InvalidArgumentException('A foreign currency zone needs an exchange rate.');
        }

        $net = $this->fx->convert($breakdown->unitNetMinor, $zone->currency_code, $rate, $marginBasisPoints);
        $tax = $this->fx->convert($tryTax->taxMinor, $zone->currency_code, $rate, $marginBasisPoints);

        return $this->build($zone->currency_code, $net, $tryTax, $tax, $breakdown->quantity);
    }

    private function build(string $currency, int $unitNet, TaxLine $line, int $unitTax, int $quantity): PriceQuote
    {
        return new PriceQuote(
            currencyCode: $currency,
            unitNetMinor: $unitNet,
            tax: new TaxLine($line->taxCode, $line->rateNumerator, $line->rateDenominator, $unitTax),
            unitGrossMinor: $unitNet + $unitTax,
            quantity: $quantity,
            lineNetMinor: $unitNet * $quantity,
            lineTaxMinor: $unitTax * $quantity,
            lineGrossMinor: ($unitNet + $unitTax) * $quantity,
        );
    }
}
