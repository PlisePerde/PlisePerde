<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Product;
use App\Services\Cache\RequestMemo;
use App\Services\Customers\CustomerGroupContext;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * The starting price a signed-in group member sees on the product page and the cards, labelled as the dealer price (B2B-18). It is
 * worked out for the person only: public outputs (page cache, JSON-LD, feed, mirrors) keep reading the retail {@see StartingPrice}
 * (B2B-19, B2B-20). Null means the visitor sees the retail price.
 */
final readonly class MemberStartingPrice
{
    public function __construct(
        private CustomerGroupContext $groups,
        private StartingPrice $retail,
        private PricingService $pricing,
        private PriceDisplay $display,
        private RequestMemo $memo,
    ) {}

    public function for(Product|int $product): ?Money
    {
        $userId = Auth::id();

        if (! is_int($userId)) {
            return null;
        }

        $groupId = $this->memo->remember('member-price-group:'.$userId, fn (): ?int => $this->groups->groupIdForUser($userId));

        if ($groupId === null) {
            return null;
        }

        $product = $product instanceof Product ? $product : Product::query()->find($product);

        return $product instanceof Product
            ? $this->memo->remember('member-price:'.$groupId.':'.$product->id, fn (): ?Money => $this->priced($product, $groupId))
            : null;
    }

    private function priced(Product $product, int $groupId): ?Money
    {
        $configuration = $this->retail->configuration($product);

        if (! $configuration instanceof ValidConfiguration) {
            return null;
        }

        try {
            $breakdown = $this->pricing->price($configuration, $groupId);
        } catch (InvalidConfigurationException|LogicException) {
            return null;
        }

        if (! $breakdown->isDealerPriced()) {
            return null;
        }

        $zone = $this->display->zone();

        return $this->display->money($this->display->shown($breakdown->unitNetMinor, $product, $zone), $zone);
    }
}
