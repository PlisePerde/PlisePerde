<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ValidConfiguration;
use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CartLine;
use App\Data\Regions\PriceQuote;
use App\Enums\ProductType;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * The cart as promotions measure it. Lines are worth their net amount in the cart's currency; in a base currency cart whose
 * catalogue holds VAT-included amounts (spec 062) they are worth the typed amounts with VAT, which campaign amounts and thresholds
 * are then typed in too.
 */
final readonly class PromotionBasis
{
    public function __construct(private BaseCurrency $baseCurrency) {}

    /**
     * @param  array<int, array{config: ValidConfiguration, breakdown: PriceBreakdown, quote: PriceQuote, net: int}>  $lines  priced lines in cart order
     */
    public function of(array $lines, string $currencyCode): CartBasis
    {
        $categories = $this->categoriesOf(array_map(static fn (array $line): int => $line['config']->product->id, array_values($lines)));
        $reached = [];

        foreach (array_values($lines) as $position => $line) {
            $breakdown = $line['breakdown'];
            $typed = $this->typedUnit($breakdown, $currencyCode);
            $quantity = $line['quote']->quantity;

            $reached[] = new CartLine(
                position: $position,
                productId: $line['config']->product->id,
                variantId: $breakdown->variantId,
                categoryIds: $categories[$line['config']->product->id] ?? [],
                netMinor: $typed === null ? $line['net'] : $typed * $quantity,
                quantity: $quantity,
                unitNetMinor: $typed ?? $line['quote']->unitNetMinor,
                areaMm2: ($breakdown->billableAreaMm2 ?? 0) * $quantity,
                dealer: $breakdown->isSpecialPriced(),
                service: $line['config']->product->type === ProductType::Service,
            );
        }

        return CartBasis::fromLines($reached);
    }

    /**
     * The typed unit price with VAT a line is measured with; null when it is measured net.
     */
    public function typedUnit(PriceBreakdown $breakdown, string $currencyCode): ?int
    {
        return $this->baseCurrency->is($currencyCode) ? $breakdown->enteredUnitMinor : null;
    }

    /**
     * @param  list<int>  $productIds
     * @return array<int, list<int>> category ids per product id
     */
    private function categoriesOf(array $productIds): array
    {
        $map = [];

        foreach (DB::table('category_product')->whereIn('product_id', array_values(array_unique($productIds)))->get(['product_id', 'category_id']) as $row) {
            $map[(int) $row->product_id][] = (int) $row->category_id;
        }

        return $map;
    }
}
