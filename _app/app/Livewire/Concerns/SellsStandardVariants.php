<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductVariant;
use App\Services\Catalog\WizardCatalog;
use App\Services\Inventory\StockAvailability;
use App\Services\Pricing\ConfigurationValidator;
use App\Settings\InventorySettings;
use App\Settings\PricingSettings;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * What the wizard does for a standard (ready-made) product: it is bought as a variant instead of a size (brief-adaptation.md
 * row 3), starts with its default values chosen and strikes sold-out variants through. The quantity limit is shared.
 */
trait SellsStandardVariants
{
    /** Made-to-measure products ask for a size; standard products are bought as a variant. */
    #[Locked]
    public bool $madeToMeasure = true;

    /** Stock code of the chosen variant of a standard product whose variants are not told apart by a fabric option. */
    public string $variantKey = '';

    public function chooseVariant(string $skuKey): void
    {
        // A sold-out pill is blocked in the view; the server refuses it too unless it is the one already chosen.
        if (array_any($this->variantChoices, fn (array $variant): bool => $variant['key'] === $skuKey && (! $variant['soldOut'] || $this->variantKey === $skuKey))) {
            $this->variantKey = $skuKey;
            $this->dispatch('product-sku-changed', sku: $skuKey);
        }
    }

    /**
     * The variants a standard product offers when no fabric option already tells them apart; empty for a single variant.
     *
     * @return list<array{key: string, label: string, soldOut: bool}>
     */
    #[Computed]
    public function variantChoices(): array
    {
        $hasFabricStep = collect($this->groups)->contains(static fn (array $step): bool => $step['group']->code_key === OptionGroup::FABRIC_CODE);

        if ($this->madeToMeasure || $hasFabricStep) {
            return [];
        }

        $variants = app(WizardCatalog::class)->activeVariants($this->productId);

        return $variants->count() < 2 ? [] : array_values($variants->map(fn (ProductVariant $variant): array => [
            'key' => $variant->sku_key,
            'label' => (string) ($variant->fabricOption?->translatedOrDefault('name', app()->getLocale()) ?? $variant->sku_key),
            'soldOut' => $this->isSoldOut($variant->id),
        ])->all());
    }

    /**
     * Whether one variant of a standard product, with the options chosen so far, cannot be bought now (a sold-out variant is
     * struck through and cannot be picked, error-empty-states.md §4).
     */
    private function isSoldOut(int $variantId): bool
    {
        $options = [];

        foreach ($this->groups as $step) {
            $chosen = collect($step['options'])->firstWhere('value_key', $this->choices[$step['group']->code_key] ?? null);

            if ($chosen instanceof Option) {
                $options[] = $chosen->id;
            }
        }

        try {
            $configuration = app(ConfigurationValidator::class)->validate(new PriceRequest($this->productId, $variantId, null, null, $options, 1));
        } catch (InvalidConfigurationException) {
            return false;
        }

        return ! $this->canBeBought($configuration);
    }

    /**
     * Whether the chosen configuration of a standard product is on the shelf; null while the choices are incomplete (stock line).
     */
    #[Computed]
    public function inStock(): ?bool
    {
        if ($this->madeToMeasure) {
            return null;
        }

        $configuration = $this->validConfiguration();

        return $configuration instanceof ValidConfiguration ? $this->canBeBought($configuration) : null;
    }

    /**
     * With backorders on, a short material delays the delivery instead of refusing the order (STK-34).
     */
    private function canBeBought(ValidConfiguration $configuration): bool
    {
        return app(InventorySettings::class)->allow_backorder || app(StockAvailability::class)->isSellable($configuration);
    }

    /**
     * A standard product starts with its default values chosen, so price, stock and "add to cart" work at once.
     */
    private function preselectStandardChoices(): void
    {
        if ($this->madeToMeasure) {
            return;
        }

        $defaults = app(WizardCatalog::class)->defaults($this->productId);

        foreach ($this->groups as $step) {
            $default = collect($step['options'])->firstWhere('id', $defaults[$step['group']->id] ?? null) ?? collect($step['options'])->first();

            if ($default instanceof Option && ! isset($this->choices[$step['group']->code_key])) {
                $this->choices[$step['group']->code_key] = $default->value_key;
            }
        }
    }

    #[Computed]
    public function maxQuantity(): int
    {
        return max(1, app(PricingSettings::class)->max_quantity);
    }

    private function variantId(?int $fabricId): ?int
    {
        if ($fabricId !== null) {
            return app(WizardCatalog::class)->variantIdOfFabric($this->productId, $fabricId);
        }

        if ($this->madeToMeasure || $this->variantChoices === []) {
            return null;
        }

        $key = $this->variantKey !== '' ? $this->variantKey : $this->variantChoices[0]['key'];

        return app(WizardCatalog::class)->activeVariants($this->productId)->firstWhere('sku_key', $key)?->id;
    }
}
