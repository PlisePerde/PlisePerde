<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Data\Regions\TaxLine;
use App\Models\Product;
use App\Models\ProductZoneTaxOverride;
use App\Models\Zone;
use App\Models\ZoneTaxRule;
use App\Services\Cache\RequestMemo;
use App\Services\Pricing\MoneyRounding;
use App\Services\Pricing\PricingReads;
use Carbon\CarbonInterface;
use LogicException;

/**
 * VAT of a net line by zone mode, product override and the rule valid on the given date (FYT-34, BLG-20…BLG-25).
 * exempt: zero; custom: the product override's own rate, else the zone's rule for the product's tax class; domestic: the home
 * country's rule for the tax class (BLG-24), whichever zone the sale is in.
 */
final readonly class TaxCalculator
{
    private const string TAX_CODE_EXEMPT = 'exempt';

    public function __construct(private MoneyRounding $rounding, private RequestMemo $memo, private CountryZones $zones, private PricingReads $reads) {}

    /**
     * The VAT mode that applies to a product in a zone: its own override, else the zone's (null while the zone is undecided, Q-15).
     */
    public function modeFor(Product $product, Zone $zone): ?string
    {
        $override = $this->overrideFor($product, $zone);

        return $override instanceof ProductZoneTaxOverride ? $override->tax_mode : $zone->tax_mode;
    }

    private function overrideFor(Product $product, Zone $zone): ?ProductZoneTaxOverride
    {
        // A product list asks for the same product, zone and class many times while one page is built (AC-PERF-05).
        return $this->memo->remember('tax:override:'.$product->id.':'.$zone->id, fn (): ?ProductZoneTaxOverride => $this->reads->taxOverride($product->id, $zone->id));
    }

    public function forNet(int $netMinor, Product $product, Zone $zone, CarbonInterface $at): TaxLine
    {
        $override = $this->overrideFor($product, $zone);
        $mode = $override instanceof ProductZoneTaxOverride ? $override->tax_mode : $zone->tax_mode;

        if ($mode === null) {
            throw new LogicException('The zone has no decided VAT mode (Q-15).');
        }

        if ($mode === 'exempt') {
            return new TaxLine(self::TAX_CODE_EXEMPT, 0, 1, 0);
        }

        if ($mode === 'custom' && $override instanceof ProductZoneTaxOverride && $override->rate_numerator !== null && $override->rate_denominator !== null) {
            return $this->line('vat', $override->rate_numerator, $override->rate_denominator, $netMinor);
        }

        $ruleZone = $mode === 'domestic' ? ($this->zones->home() ?? $zone) : $zone;
        $rule = $this->ruleFor($ruleZone->id, $product->tax_class_id, $at);

        if (! $rule instanceof ZoneTaxRule) {
            throw new LogicException('No VAT rule is valid for this zone and tax class on that date.');
        }

        return $this->line($rule->tax_code, $rule->rate_numerator, $rule->rate_denominator, $netMinor);
    }

    /**
     * The VAT of a line whose price was typed with the home VAT in it (spec 062): in a zone that charges the same rate as the home
     * country, the VAT is what is left of the typed amount, so the customer pays exactly what was typed (KK-02). Every other zone
     * puts its own VAT on the net amount (KK-04). Without a typed amount this is {@see forNet()}.
     */
    public function forLine(int $netMinor, ?int $enteredMinor, Product $product, Zone $zone, CarbonInterface $at, ?TaxLine $homeRate = null): TaxLine
    {
        $line = $this->forNet($netMinor, $product, $zone, $at);

        if ($enteredMinor === null || ! $homeRate instanceof TaxLine || ! $line->hasSameRateAs($homeRate)) {
            return $line;
        }

        return new TaxLine($line->taxCode, $line->rateNumerator, $line->rateDenominator, $enteredMinor - $netMinor);
    }

    /**
     * Splits an amount that holds VAT at the given rate into net and VAT; net + VAT is always the given amount (spec 062, KK-03):
     * net = rounded(amount × denominator / (denominator + numerator)), VAT = amount − net.
     *
     * @return array{net: int, tax: int}
     */
    public function splitGross(int $grossMinor, TaxLine $rate): array
    {
        $net = $this->rounding->ratio(bcmul((string) $grossMinor, (string) $rate->rateDenominator, 0), $rate->rateDenominator + $rate->rateNumerator);

        return ['net' => $net, 'tax' => $grossMinor - $net];
    }

    /**
     * The VAT of a net amount at an already resolved rate, rounded by the one rule (FYT-07).
     */
    public function atRate(int $netMinor, TaxLine $rate): int
    {
        return $this->rounding->ratio(bcmul((string) $netMinor, (string) $rate->rateNumerator, 0), $rate->rateDenominator);
    }

    private function ruleFor(int $zoneId, int $taxClassId, CarbonInterface $at): ?ZoneTaxRule
    {
        return $this->memo->remember('tax:rule:'.$zoneId.':'.$taxClassId.':'.$at->getTimestamp(), static fn (): ?ZoneTaxRule => ZoneTaxRule::query()
            ->where('zone_id', $zoneId)
            ->where('tax_class_id', $taxClassId)
            ->where('valid_from', '<=', $at)
            ->where(static fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>', $at))
            ->orderByDesc('valid_from')
            ->first());
    }

    private function line(string $code, int $numerator, int $denominator, int $netMinor): TaxLine
    {
        return new TaxLine($code, $numerator, $denominator, $this->rounding->ratio(bcmul((string) $netMinor, (string) $numerator, 0), $denominator));
    }
}
