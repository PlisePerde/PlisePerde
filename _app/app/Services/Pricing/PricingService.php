<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\BillableSize;
use App\Data\Pricing\ConfigurationError;
use App\Data\Pricing\GroupPrice;
use App\Data\Pricing\OptionLine;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\ConfigurationErrorCode;
use App\Enums\PriceAdjustmentKind;
use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Option;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Services\Cart\FabricSamples;
use App\Services\Catalog\MatrixPriceLookup;
use App\Services\Customers\GroupDiscountResolver;
use App\Services\Customers\GroupPriceResolver;
use LogicException;

/**
 * The only calculator of prices (FYT-01). Steps: base price (strategy) → option surcharges → [B2B dealer discount,
 * campaigns, VAT, currency: later phases, same order, FYT-14]. Integer maths only; one rounding per figure (FYT-07).
 */
final readonly class PricingService
{
    public function __construct(private MoneyRounding $rounding, private MatrixPriceLookup $matrices, private GroupDiscountResolver $groupDiscounts, private GroupPriceResolver $groupPrices, private FabricSamples $samples, private BillableSizeResolver $sizes, private PriceEntry $entry, private PricingReads $reads) {}

    /**
     * @param  bool|null  $taxIncluded  how the catalogue amounts are read; null follows the setting (a placed order that is priced
     *                                  again, e.g. after a measurement, keeps the way it was priced, spec 062 KK-05)
     */
    public function price(ValidConfiguration $configuration, ?int $customerGroupId = null, ?bool $taxIncluded = null): PriceBreakdown
    {
        $product = $configuration->product;
        $size = $this->billableSize($configuration);
        $area = $size?->areaMm2;
        // Step 1 for a group member (B2B-06): the group's own price list entry replaces the retail base; services and fabric samples keep their price.
        $groupPrice = $customerGroupId === null || $product->type === ProductType::Service || $product->type === ProductType::FabricSample ? null : $this->groupPrices->for($customerGroupId, $product, $configuration->variant->id);
        $matrix = $product->pricing_strategy === PricingStrategy::Matrix ? $this->matrixFor($configuration, $groupPrice) : null;
        $base = $this->baseMinor($configuration, $area, $size, $groupPrice, $matrix);
        $lines = $this->optionLines($configuration, $base, $area);

        $listUnit = $base + array_sum(array_map(static fn (OptionLine $line): int => $line->amountMinor, $lines));

        if ($listUnit < 0) {
            throw new LogicException('A unit price below zero means the surcharge setup is wrong (FYT-25).');
        }

        if ($listUnit > config()->integer('pricing.max_unit_minor')) {
            throw new InvalidConfigurationException([new ConfigurationError(ConfigurationErrorCode::PriceTooHigh)]);
        }

        // Step 3 of the order (B2B-13): the dealer discount on the optioned net unit price; services are never discounted (B2B-14).
        // A price list entry is the more specific rule for its product, so no percentage is taken on top of it (B2B-10, B2B-11).
        $rule = $customerGroupId === null || $groupPrice instanceof GroupPrice || $product->type === ProductType::Service ? null : $this->groupDiscounts->for($customerGroupId, $product);
        $groupDiscount = $rule === null ? 0 : $this->rounding->ratio(bcmul((string) $listUnit, (string) $rule['bp'], 0), 10000);
        $unitNet = $listUnit - $groupDiscount;
        $entered = null;

        // Spec 062: the steps above worked on the typed amounts; the net figures are split out of them here, in one place.
        if ($taxIncluded ?? $this->entry->includesTax()) {
            $rate = $this->entry->homeRate($product);
            $entered = $unitNet;
            $unitNet = $this->entry->netOf($entered, $rate);
            $listUnit = $this->entry->netOf($listUnit, $rate);
            $groupDiscount = $listUnit - $unitNet;
        }

        return new PriceBreakdown(
            productId: $product->id,
            variantId: $configuration->variant->id,
            priceVersion: $product->price_version,
            policyVersion: config()->integer('pricing.policy_version'),
            strategy: $product->pricing_strategy->value,
            billableAreaMm2: $area,
            baseMinor: $base,
            optionLines: $lines,
            listUnitNetMinor: $listUnit,
            unitNetMinor: $unitNet,
            quantity: $configuration->quantity,
            lineNetMinor: $unitNet * $configuration->quantity,
            groupDiscountMinor: $groupDiscount,
            groupDiscountBp: $rule['bp'] ?? null,
            billedWidthMm: $size?->widthMm,
            billedHeightMm: $size?->heightMm,
            groupPriceListed: $groupPrice instanceof GroupPrice,
            enteredUnitMinor: $entered,
            matrixId: $matrix?->id,
        );
    }

    /**
     * What one value adds to the unit net price next to the choices made so far (SHB-12), with the dealer discount the visitor
     * gets. A fixed surcharge needs nothing else; one per area needs a size (the priced one, SHB-12a); a percentage needs a size
     * and a fabric, because it is taken on the base price. Null while the amount cannot be calculated yet. A value without a
     * surcharge costs 0. In a VAT-included catalogue (spec 062) the typed amount is returned beside the net split out of it, so the
     * page shows exactly what was typed and never adds VAT twice.
     *
     * @param  int|null  $override  the product's own amount for this value, which replaces the value's amount
     * @return array{net: int, entered: int|null}|null
     */
    public function optionEffect(Product $product, Option $option, ?int $override, ?ProductVariant $variant, ?int $widthMm, ?int $heightMm, ?int $customerGroupId = null): ?array
    {
        $kind = $option->price_adjustment_kind;

        if ($kind === PriceAdjustmentKind::None || $kind === PriceAdjustmentKind::Fixed) {
            $amount = $this->surcharge($option, $override, 0, null);
        } elseif ($widthMm === null || $heightMm === null) {
            return null;
        } elseif ($kind === PriceAdjustmentKind::PerArea) {
            $amount = $this->surcharge($option, $override, 0, $this->sizes->resolve($product, $widthMm, $heightMm)->areaMm2);
        } else {
            $base = $this->previewBaseMinor($product, $variant, $widthMm, $heightMm, $customerGroupId);

            if ($base === null) {
                return null;
            }

            $amount = $this->surcharge($option, $override, $base, null);
        }

        $rule = $customerGroupId === null || $product->type === ProductType::Service ? null : $this->groupDiscounts->for($customerGroupId, $product);

        $amount = $rule === null ? $amount : $amount - $this->rounding->ratio(bcmul((string) $amount, (string) $rule['bp'], 0), 10000);

        if (! $this->entry->includesTax()) {
            return ['net' => $amount, 'entered' => null];
        }

        $net = $this->entry->netOf(abs($amount), $this->entry->homeRate($product));

        return ['net' => $amount < 0 ? -$net : $net, 'entered' => $amount];
    }

    private function previewBaseMinor(Product $product, ?ProductVariant $variant, int $widthMm, int $heightMm, ?int $customerGroupId): ?int
    {
        if (! $variant instanceof ProductVariant) {
            return null;
        }

        $configuration = new ValidConfiguration($product, $variant, $widthMm, $heightMm, [], 1);
        $groupPrice = $customerGroupId === null ? null : $this->groupPrices->for($customerGroupId, $product, $variant->id);

        try {
            $size = $this->billableSize($configuration);

            $matrix = $product->pricing_strategy === PricingStrategy::Matrix ? $this->matrixFor($configuration, $groupPrice) : null;

            return $this->baseMinor($configuration, $size?->areaMm2, $size, $groupPrice, $matrix);
        } catch (LogicException) {
            // No matrix cell covers this size: the amount is unknown, and the page prints the percentage alone.
            return null;
        }
    }

    public function billableArea(ValidConfiguration $configuration): ?int
    {
        return $this->billableSize($configuration)?->areaMm2;
    }

    public function billableSize(ValidConfiguration $configuration): ?BillableSize
    {
        if ($configuration->widthMm === null || $configuration->heightMm === null) {
            return null;
        }

        return $this->sizes->resolve($configuration->product, $configuration->widthMm, $configuration->heightMm);
    }

    private function baseMinor(ValidConfiguration $configuration, ?int $area, ?BillableSize $size, ?GroupPrice $groupPrice, ?PriceMatrix $matrix): int
    {
        $variant = $configuration->variant;

        return match ($configuration->product->pricing_strategy) {
            PricingStrategy::Fixed => $configuration->product->type === ProductType::FabricSample ? ($this->samples->feeMinor() ?? $variant->base_price_minor) : ($groupPrice->priceMinor ?? $variant->base_price_minor),
            PricingStrategy::Area => $this->rounding->ratio(bcmul((string) ($groupPrice->priceMinor ?? $variant->base_price_minor), (string) ($area ?? 0), 0), config()->integer('pricing.square_metre_mm2')),
            PricingStrategy::Matrix => $this->matrixBase($size, $matrix),
        };
    }

    private function matrixBase(?BillableSize $size, ?PriceMatrix $matrix): int
    {
        $amount = $matrix instanceof PriceMatrix && $size instanceof BillableSize
            ? $this->matrices->amountMinor($matrix, $size->widthMm, $size->heightMm)
            : null;

        if ($amount === null) {
            throw new LogicException('No matrix cell covers this size; publish validation should have prevented it (FYT-19).');
        }

        return $amount;
    }

    /**
     * The group's matrix wins for a group member (B2B-06); otherwise a chosen value with its own matrix; otherwise the product's default matrix (Q-45).
     */
    private function matrixFor(ValidConfiguration $configuration, ?GroupPrice $groupPrice): ?PriceMatrix
    {
        $chosen = $configuration->optionIds();
        $ownMatrixId = $this->reads->productOptions($configuration->product->id)
            ->first(static fn (ProductOption $link): bool => $link->price_matrix_id !== null && in_array($link->option_id, $chosen, true))?->price_matrix_id;
        $matrixId = $groupPrice->matrixId ?? $ownMatrixId ?? $configuration->product->default_price_matrix_id;

        return $matrixId === null ? null : $this->reads->activeMatrix($configuration->product->id, (int) $matrixId);
    }

    /**
     * @return list<OptionLine>
     */
    private function optionLines(ValidConfiguration $configuration, int $base, ?int $area): array
    {
        $overrides = $this->reads->productOptions($configuration->product->id)
            ->mapWithKeys(static fn (ProductOption $link): array => [$link->option_id => $link->price_adjustment_override_minor]);

        $lines = [];

        foreach ($configuration->options as $option) {
            $amount = $this->surcharge($option, $overrides[$option->id] ?? null, $base, $area);

            if ($option->price_adjustment_kind !== PriceAdjustmentKind::None) {
                $lines[] = new OptionLine($option->id, $option->price_adjustment_kind->value, $amount);
            }
        }

        return $lines;
    }

    private function surcharge(Option $option, ?int $override, int $base, ?int $area): int
    {
        $minor = $override ?? $option->price_adjustment_minor;

        return match ($option->price_adjustment_kind) {
            PriceAdjustmentKind::None => 0,
            PriceAdjustmentKind::Fixed => $minor,
            PriceAdjustmentKind::PerArea => $this->rounding->ratio(bcmul((string) $minor, (string) ($area ?? 0), 0), config()->integer('pricing.square_metre_mm2')),
            PriceAdjustmentKind::Percent => $this->rounding->ratio(bcmul((string) $base, (string) $option->price_adjustment_bp, 0), 10000),
        };
    }
}
