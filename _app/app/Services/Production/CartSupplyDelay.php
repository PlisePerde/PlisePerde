<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Pricing\PriceRequest;
use App\Data\Production\ResolvedRecipe;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\RecipeException;
use App\Models\Cart;
use App\Services\Inventory\SupplyLeadTime;
use App\Services\Pricing\ConfigurationValidator;
use App\Settings\InventorySettings;

/**
 * Extra days a cart waits for material the stock cannot cover today (Q-60): the whole cart's material need is totalled per material
 * and the longest supply lead time among the short ones is returned. Lines that cannot be resolved add nothing; checkout rejects them.
 */
final readonly class CartSupplyDelay
{
    public function __construct(private ConfigurationValidator $validator, private RecipeResolver $recipes, private SupplyLeadTime $leadTime, private InventorySettings $settings) {}

    public function daysFor(Cart $cart): int
    {
        if (! $this->settings->allow_backorder) {
            return 0;
        }

        $needs = [];

        foreach ($cart->items as $item) {
            try {
                $config = $this->validator->validate(new PriceRequest($item->product_id, $item->variant_id, $item->width_mm, $item->height_mm, array_values(array_map(intval(...), $item->configuration['options'] ?? [])), $item->quantity));
                $recipe = $this->recipes->resolve($config);
            } catch (InvalidConfigurationException|RecipeException $exception) {
                // A configuration the recipe cannot produce is logged for staff (URT-13).
                if ($exception instanceof RecipeException) {
                    report($exception);
                }

                continue;
            }

            if (! $recipe instanceof ResolvedRecipe) {
                continue;
            }

            foreach ($recipe->materials as $materialId => $quantity) {
                $needs[$materialId] = ($needs[$materialId] ?? 0) + $quantity;
            }
        }

        return $this->leadTime->daysForShortfall($needs);
    }
}
