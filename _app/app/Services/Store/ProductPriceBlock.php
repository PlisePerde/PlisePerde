<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Pricing\ShownPrice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Payments\InstallmentTable;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Promotions\CartDiscountBadge;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use Illuminate\Support\Carbon;

/**
 * Everything the product page says about money above the fold (T-2.13.04, T-4.1.05): the starting price (the same `ShownPrice` the
 * JSON-LD and the feed print), the honest struck-through price, when the sale ends, the VAT words, the "in the cart %10" badge
 * (conditional discounts never change the price, KMP-47) and the instalment note (ODM-24). Nothing here is typed into a page.
 */
final readonly class ProductPriceBlock
{
    public function __construct(
        private ShownPriceResolver $prices,
        private PriceDisplay $display,
        private CartDiscountBadge $cartBadge,
        private InstallmentTable $installments,
        private GeneralSettings $general,
    ) {}

    /**
     * @return array{price: Money, compareAt: Money|null, vatLabel: string|null, vatGross: string|null, saleEnds: string|null, saleStartsAt: string|null, saleEndsAt: string|null, saleLowestPrice: Money|null, cartBadge: string|null, cartCondition: string|null, installment: string|null}|null null when the product cannot be priced yet
     */
    public function for(Product $product, string $locale, ?ProductVariant $variant = null): ?array
    {
        $zone = $this->display->zone();
        $shown = $this->prices->forProduct($product, $variant, $zone);

        if (! $shown instanceof ShownPrice) {
            return null;
        }

        $price = $this->display->money($shown->priceMinor, $zone);
        $badge = $this->cartBadge->badge($product);

        return [
            'price' => $price,
            'compareAt' => $shown->compareAtMinor === null ? null : $this->display->money($shown->compareAtMinor, $zone),
            'vatLabel' => $this->display->label($zone, $product),
            'vatGross' => $this->display->grossNote($zone, $product, $price),
            'saleEnds' => $shown->onSale && $shown->endsAt !== null ? $this->endLabel($shown->endsAt, $locale) : null,
            'saleStartsAt' => $shown->onSale ? $shown->startsAt : null,
            'saleEndsAt' => $shown->onSale ? $shown->endsAt : null,
            // The struck-through amount is by rule the lowest price of the last days before the sale began (KMP-46), so it is the promo terms' reference.
            'saleLowestPrice' => $shown->onSale && $shown->compareAtMinor !== null ? $this->display->money($shown->compareAtMinor, $zone) : null,
            'cartBadge' => $badge['label'] ?? null,
            'cartCondition' => $badge['condition'] ?? null,
            'installment' => $this->installments->productNote($this->display->gross($shown->netMinor, $product, $zone, $shown->enteredMinor), $price->currencyCode, $price->exponent, $locale),
        ];
    }

    private function endLabel(string $endsAt, string $locale): string
    {
        $moment = Carbon::parse($endsAt, 'UTC')->setTimezone($this->general->timezone);
        $moment->locale($locale);

        return (string) __('product_extras.sale_ends', ['date' => $moment->isoFormat('LL')], $locale);
    }
}
