<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Production\ResolvedRecipe;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Production\RecipeException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Production\RecipeResolver;
use App\Settings\InventorySettings;
use Illuminate\Support\Facades\DB;

/**
 * Whether the stock covers a whole cart: what the buyer adds or raises is checked together with what is already in the cart, so no
 * quantity can go past the free stock (AC-BR-11, STK-27). With backorders allowed (Q-60) nothing is refused here. This is the
 * early, informing check; the reservation at checkout is the binding one (SHB-10).
 */
final readonly class CartStock
{
    public function __construct(private ConfigurationValidator $validator, private RecipeResolver $recipes, private InventorySettings $settings) {}

    /**
     * @param  int|null  $replacedItemId  the line an edit replaces, which no longer counts
     */
    public function covers(?Cart $cart, ValidConfiguration $added, ?int $replacedItemId = null): bool
    {
        if ($this->settings->allow_backorder) {
            return true;
        }

        $needs = $cart instanceof Cart ? $this->needsOf($cart, without: $replacedItemId) : [];

        return $this->fits($this->add($needs, $added));
    }

    public function coversQuantity(Cart $cart, CartItem $item, int $quantity): bool
    {
        if ($this->settings->allow_backorder || $quantity <= $item->quantity) {
            return true;
        }

        return $this->fits($this->needsOf($cart, [$item->id => $quantity]));
    }

    /**
     * @param  array<int, int>  $quantities  cart item id => quantity to assume instead of the stored one
     * @return array<int, int> material id => need of every line of the cart
     */
    private function needsOf(Cart $cart, array $quantities = [], ?int $without = null): array
    {
        $needs = [];

        foreach (CartItem::query()->where('cart_id', $cart->id)->when($without !== null, static fn ($query) => $query->whereKeyNot($without))->orderBy('id')->get() as $item) {
            try {
                $configuration = $this->validator->validate(new PriceRequest($item->product_id, $item->variant_id, $item->width_mm, $item->height_mm, array_values(array_map(intval(...), $item->configuration['options'] ?? [])), $quantities[$item->id] ?? $item->quantity));
            } catch (InvalidConfigurationException) {
                continue;
            }

            $needs = $this->add($needs, $configuration);
        }

        return $needs;
    }

    /**
     * A configuration the recipe cannot resolve adds nothing here: it is a setup problem the order refuses with its own message.
     *
     * @param  array<int, int>  $needs
     * @return array<int, int>
     */
    private function add(array $needs, ValidConfiguration $configuration): array
    {
        try {
            $recipe = $this->recipes->resolve($configuration);
        } catch (RecipeException) {
            return $needs;
        }

        foreach ($recipe instanceof ResolvedRecipe ? $recipe->materials : [] as $materialId => $quantity) {
            $needs[$materialId] = ($needs[$materialId] ?? 0) + $quantity;
        }

        return $needs;
    }

    /**
     * @param  array<int, int>  $needs
     */
    private function fits(array $needs): bool
    {
        if ($needs === []) {
            return true;
        }

        $free = DB::table('inventory_levels')->whereIn('material_id', array_keys($needs))->get(['material_id', 'on_hand_qty', 'reserved_qty'])
            ->mapWithKeys(static fn (\stdClass $level): array => [(int) $level->material_id => (int) $level->on_hand_qty - (int) $level->reserved_qty]);

        return array_all($needs, static fn (int $need, int $materialId): bool => $free->get($materialId, 0) >= $need);
    }
}
