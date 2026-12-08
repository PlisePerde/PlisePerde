<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Offer;
use App\Models\Order;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;

/**
 * The second and third step of the offer funnel (KMP-45): a line added to the cart is credited to an offer this visitor was shown for
 * that product, and an order counts once for every offer that brought a line into it, with the net revenue of those lines.
 */
final readonly class OfferTracker
{
    public function __construct(private OfferDailyStats $stats) {}

    /**
     * Credits the line to the first running offer of this session that offers its product; a line already credited keeps its offer,
     * so adding more of it later does not count again.
     */
    public function addedToCart(Cart $cart, CartItem $item, Session $session): void
    {
        if ($item->offer_id !== null || $item->parent_line_hash !== null) {
            return;
        }

        $shownIds = array_map(intval(...), array_keys((array) $session->get(OfferService::SHOWN_SESSION_KEY, [])));

        if ($shownIds === []) {
            return;
        }

        $now = now();
        $offer = Offer::query()->whereIn('id', $shownIds)->where('offer_product_id', $item->product_id)->where('is_active', true)
            ->where(static fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(static fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('sort_order')->orderBy('id')->first();

        if (! $offer instanceof Offer) {
            return;
        }

        $item->update(['offer_id' => $offer->id]);
        $this->stats->raise($offer->id, $cart->currency_code, ['add_to_carts' => 1]);
    }

    /**
     * @param  iterable<array{item: CartItem, net: int, discount: int}>  $lines  the priced lines of the placed order
     */
    public function ordered(Order $order, iterable $lines): void
    {
        $perOffer = [];

        foreach ($lines as $line) {
            if ($line['item']->offer_id !== null) {
                $perOffer[$line['item']->offer_id] = ($perOffer[$line['item']->offer_id] ?? 0) + $line['net'] - $line['discount'];
            }
        }

        foreach ($perOffer as $offerId => $revenueMinor) {
            $this->stats->raise($offerId, $order->currency_code, ['orders' => 1, 'revenue_minor' => $revenueMinor]);
        }
    }
}
