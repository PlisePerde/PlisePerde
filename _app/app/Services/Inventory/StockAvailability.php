<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Data\Pricing\ValidConfiguration;
use App\Data\Production\ResolvedRecipe;
use App\Exceptions\Production\RecipeException;
use App\Services\Cache\FailSoftCache;
use App\Services\Pricing\PricingReads;
use App\Services\Production\RecipeResolver;
use App\Settings\InventorySettings;

/**
 * Whether a configuration can be sold now (docs/03-domain/inventory.md STK-27): the recipe's need of every material must not
 * exceed on_hand − reserved. A product without stock tracking, or one whose recipe cannot be resolved (a data problem, not a
 * stock one), counts as sellable. The answer is cached for `inventory.availability_cache_seconds`.
 */
final readonly class StockAvailability
{
    public function __construct(private RecipeResolver $recipes, private InventorySettings $settings, private PricingReads $reads) {}

    public function isSellable(ValidConfiguration $configuration): bool
    {
        // Inside a list the rows are already read: working the answer out is cheaper than a cache read for every product.
        if ($this->reads->holds($configuration->product->id)) {
            return $this->compute($configuration);
        }

        $key = 'availability:'.sha1(json_encode([$configuration->product->id, $configuration->variant->id, $configuration->widthMm, $configuration->heightMm, $configuration->optionIds(), $configuration->quantity], JSON_THROW_ON_ERROR));

        return app(FailSoftCache::class)->remember($key, max(0, $this->settings->availability_cache_seconds), fn (): bool => $this->compute($configuration));
    }

    /**
     * How many times this configuration (with its quantity) can be made from the free stock right now; null when no stock
     * limits it (no recipe, or a recipe that cannot be resolved). Not cached: the wave of stock notices reads it once a run.
     */
    public function sellableTimes(ValidConfiguration $configuration): ?int
    {
        try {
            $recipe = $this->recipes->resolve($configuration);
        } catch (RecipeException $exception) {
            report($exception);

            return null;
        }

        $times = null;

        foreach ($recipe instanceof ResolvedRecipe ? $recipe->materials : [] as $materialId => $needed) {
            if ($needed <= 0) {
                continue;
            }

            $level = $this->reads->stockLevel($materialId);
            $free = $level instanceof \stdClass ? max(0, (int) $level->on_hand_qty - (int) $level->reserved_qty) : 0;
            $times = min($times ?? PHP_INT_MAX, intdiv($free, $needed));
        }

        return $times;
    }

    private function compute(ValidConfiguration $configuration): bool
    {
        try {
            $recipe = $this->recipes->resolve($configuration);
        } catch (RecipeException $exception) {
            // The data problem is logged for staff (URT-13); it is not a stock shortage.
            report($exception);

            return true;
        }

        if (! $recipe instanceof ResolvedRecipe) {
            return true;
        }

        foreach ($recipe->materials as $materialId => $needed) {
            $level = $this->reads->stockLevel($materialId);

            if (! $level instanceof \stdClass || (int) $level->on_hand_qty - (int) $level->reserved_qty < $needed) {
                return false;
            }
        }

        return true;
    }
}
