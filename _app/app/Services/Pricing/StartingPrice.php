<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductVariant;
use App\Services\Cache\RequestMemo;
use LogicException;

/**
 * The "starting price": default size, default option values, quantity 1, no customer group and no conditional
 * campaign (FYT-40). List, product card, JSON-LD and feeds all read this one value; it is never typed in (FYT-41). One page asks for
 * the same product several times (price block, wizard, JSON-LD, analytics, mirror), so the answer is worked out once per request.
 */
final readonly class StartingPrice
{
    public function __construct(private ConfigurationValidator $validator, private PricingService $pricing, private RequestMemo $memo, private PricingReads $reads) {}

    /**
     * @return PriceBreakdown|null null when the product cannot be priced yet (incomplete setup)
     */
    public function for(Product $product): ?PriceBreakdown
    {
        return $this->forVariant($product, null);
    }

    /**
     * The starting price of one variant (the first active one when none is given).
     */
    public function forVariant(Product $product, ?ProductVariant $variant): ?PriceBreakdown
    {
        return $this->memo->remember($this->key('price', $product, $variant), function () use ($product, $variant): ?PriceBreakdown {
            $configuration = $this->configuration($product, $variant);

            if (! $configuration instanceof ValidConfiguration) {
                return null;
            }

            try {
                return $this->pricing->price($configuration);
            } catch (InvalidConfigurationException|LogicException) {
                return null;
            }
        });
    }

    /**
     * The default configuration the starting price (and the availability shown next to it) is read from.
     */
    public function configuration(Product $product, ?ProductVariant $variant = null): ?ValidConfiguration
    {
        return $this->memo->remember($this->key('configuration', $product, $variant), fn (): ?ValidConfiguration => $this->resolve($product, $variant));
    }

    private function key(string $kind, Product $product, ?ProductVariant $variant): string
    {
        return implode(':', ['starting-price', $kind, $product->id, $variant->id ?? 'first', $product->default_width_mm, $product->default_height_mm]);
    }

    private function resolve(Product $product, ?ProductVariant $variant): ?ValidConfiguration
    {
        $variant ??= $this->reads->defaultVariant($product->id);

        if (! $variant instanceof ProductVariant) {
            return null;
        }

        $request = new PriceRequest($product->id, $variant->id, $product->measure('default_width_mm'), $product->measure('default_height_mm'), $this->optionIdsFor($product, $variant), 1);

        try {
            return $this->validator->validate($request);
        } catch (InvalidConfigurationException) {
            return null;
        }
    }

    /**
     * The default options with the variant's own fabric in its group, so a variant is priced and stock-checked as the wizard
     * would configure it (the feed row, its link and the page it opens then agree).
     *
     * @return list<int>
     */
    private function optionIdsFor(Product $product, ProductVariant $variant): array
    {
        $ids = $this->defaultOptionIds($product);

        if ($variant->fabric_option_id === null) {
            return $ids;
        }

        $group = array_column($this->activeValues($product), 'group', 'option')[$variant->fabric_option_id] ?? null;

        if ($group === null) {
            return $ids;
        }

        $siblings = array_column(array_filter($this->activeValues($product), static fn (array $value): bool => $value['group'] === $group), 'option');

        return array_map(static fn (int $id): int => in_array($id, $siblings, true) ? $variant->fabric_option_id : $id, $ids);
    }

    /**
     * Every active value of the product in its order, read once per request.
     *
     * @return list<array{group: int, option: int}>
     */
    private function activeValues(Product $product): array
    {
        return $this->memo->remember('starting-price:values:'.$product->id, fn (): array => array_values($this->reads->productOptions($product->id)->filter(static fn (ProductOption $value): bool => $value->is_active)
            ->map(static fn (ProductOption $value): array => ['group' => (int) $value->option_group_id, 'option' => (int) $value->option_id])->all()));
    }

    /**
     * The default value of every option group of the product: the one set on the group, else its first active value.
     *
     * @return list<int>
     */
    private function defaultOptionIds(Product $product): array
    {
        $links = $this->reads->groupLinks($product->id);
        $first = [];

        if ($links->contains(static fn (ProductOptionGroup $link): bool => $link->default_option_id === null)) {
            foreach ($this->activeValues($product) as $value) {
                $first[$value['group']] ??= $value['option'];
            }
        }

        $ids = [];

        foreach ($links as $link) {
            $chosen = $link->default_option_id ?? ($first[$link->option_group_id] ?? null);

            if (is_int($chosen)) {
                $ids[] = $chosen;
            }
        }

        return $ids;
    }
}
