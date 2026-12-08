<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CartLine;
use App\Services\Cache\RequestMemo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Narrows a cart to the lines one promotion applies to (KMP-05…KMP-08). No target row means every line; with include rows a line
 * must match one of them (product, any of its categories, its variant, its brand or one of its tags), and no exclude row may match
 * it. Sub-categories are not followed. A promotion with targets cannot be measured on a basis that does not know its lines, so that basis is empty.
 */
final readonly class PromotionTargeting
{
    public function __construct(private RequestMemo $memo) {}

    public function hasTargets(int $promotionId): bool
    {
        return $this->targets($promotionId)->isNotEmpty();
    }

    public function restrict(int $promotionId, CartBasis $basis): CartBasis
    {
        $rows = $this->targets($promotionId);

        if ($rows->isEmpty()) {
            return $basis;
        }

        $included = $rows->where('is_excluded', false);
        $excluded = $rows->where('is_excluded', true);
        $matches = fn (stdClass $target, CartLine $line): bool => match ($target->target_kind) {
            'product' => (int) $target->product_id === $line->productId,
            'category' => in_array((int) $target->category_id, $line->categoryIds, true),
            'variant' => (int) $target->variant_id === $line->variantId,
            'brand', 'tag' => in_array($line->productId, $this->productsNamed($target), true),
            default => false,
        };

        return $basis->only(static fn (CartLine $line): bool => ($included->isEmpty() || $included->contains(static fn (stdClass $target): bool => $matches($target, $line)))
            && ! $excluded->contains(static fn (stdClass $target): bool => $matches($target, $line)));
    }

    /**
     * Whether a promotion applies to a product on its own page: only a product or category target decides this; a promotion that
     * targets variants is never a product-level price (KMP-47).
     *
     * @param  list<int>  $categoryIds
     */
    public function appliesToProduct(int $promotionId, int $productId, array $categoryIds): bool
    {
        $rows = $this->targets($promotionId);

        if ($rows->isEmpty()) {
            return true;
        }

        if ($rows->contains('target_kind', 'variant')) {
            return false;
        }

        $matches = fn (stdClass $target): bool => match ($target->target_kind) {
            'product' => (int) $target->product_id === $productId,
            'category' => in_array((int) $target->category_id, $categoryIds, true),
            default => in_array($productId, $this->productsNamed($target), true),
        };
        $included = $rows->where('is_excluded', false);

        return ($included->isEmpty() || $included->contains($matches)) && ! $rows->where('is_excluded', true)->contains($matches);
    }

    /**
     * The products a brand or tag target names, read once per request.
     *
     * @return list<int>
     */
    private function productsNamed(stdClass $target): array
    {
        $kind = (string) $target->target_kind;
        $value = (string) ($kind === 'brand' ? $target->brand : $target->tag);

        return $this->memo->remember('promotion-target-products:'.$kind.':'.hash('sha256', $value), static fn (): array => array_values(
            ($kind === 'brand' ? DB::table('products')->where('brand', $value)->pluck('id') : DB::table('product_tags')->where('tag', $value)->pluck('product_id'))
                ->map(static fn (mixed $id): int => (int) $id)->all(),
        ));
    }

    /**
     * A promotion's target rows are read once per request (and again after any write), not once per product or cart line.
     *
     * @return Collection<int, stdClass>
     */
    private function targets(int $promotionId): Collection
    {
        return $this->memo->remember('promotion-targets:'.$promotionId, static fn (): Collection => DB::table('promotion_targets')->where('promotion_id', $promotionId)->get(['target_kind', 'product_id', 'category_id', 'variant_id', 'brand', 'tag', 'is_excluded']));
    }
}
