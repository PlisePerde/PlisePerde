<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Data\Offers\OfferContext;
use App\Enums\OrderAddressKind;
use App\Enums\ProductType;
use App\Models\Cart;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Slug;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Routing\ContentUrl;
use App\Services\Services\ServiceArea;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Picks the offers a visitor may see at each placement (KMP-40…44) and counts each impression once per session and day (KMP-45).
 * Offered products must be published, not already in play, and have a slug in the visitor's language. An offer limited to a price
 * zone shows in that zone only, one limited to a customer group only to signed-in members of that group (KMP-41); an offered service shows only for an address in the service area or while the address is unknown.
 */
final readonly class OfferService
{
    public const string PLACEMENT_PRODUCT_PAGE = 'product_page';

    public const string PLACEMENT_CART = 'cart';

    public const string PLACEMENT_CHECKOUT = 'checkout';

    public const string PLACEMENT_THANK_YOU = 'thank_you';

    /** Session key of the offers this visitor has been shown (offer id => day), so a later add-to-cart can be credited to one. */
    public const string SHOWN_SESSION_KEY = 'offers_shown';

    public function __construct(private BaseCurrency $baseCurrency, private ContentUrl $urls, private ServiceArea $area, private OfferDailyStats $stats, private CustomerGroupContext $groups, private MoneyFormatter $formatter) {}

    /**
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function forCart(Cart $cart, string $locale): array
    {
        return $this->forContext($this->cartContext($cart, self::PLACEMENT_CART), $locale);
    }

    /**
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function forCheckout(Cart $cart, ?int $provinceId, ?int $districtId, string $locale): array
    {
        $context = $this->cartContext($cart, self::PLACEMENT_CHECKOUT);

        return $this->forContext(new OfferContext(self::PLACEMENT_CHECKOUT, $context->productIds, $context->zoneId, $provinceId, $districtId, $context->customerGroupId), $locale);
    }

    /**
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function forProduct(int $productId, ?Cart $cart, string $locale): array
    {
        return $this->forContext(new OfferContext(self::PLACEMENT_PRODUCT_PAGE, [$productId], $cart?->zone_id, customerGroupId: $this->groups->groupIdForUser($this->userIdOf($cart))), $locale);
    }

    /**
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function forOrder(Order $order, string $locale): array
    {
        $productIds = array_values(DB::table('order_items')->where('order_id', $order->id)->pluck('product_id')->map(static fn (mixed $id): int => (int) $id)->unique()->all());
        $address = DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Shipping->value)->first(['province_name', 'district_name']);
        [$provinceId, $districtId] = $address === null ? [null, null] : $this->area->idsOf((string) $address->province_name, (string) $address->district_name);

        return $this->forContext(new OfferContext(self::PLACEMENT_THANK_YOU, $productIds, $order->zone_id, $provinceId, $districtId, $this->groups->groupIdForUser($order->user_id)), $locale);
    }

    /**
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function forContext(OfferContext $context, string $locale): array
    {
        if ($context->productIds === []) {
            return [];
        }

        $categoryIds = DB::table('category_product')->whereIn('product_id', $context->productIds)->pluck('category_id')->unique()->values()->all();
        $now = now();

        $offers = Offer::query()
            ->where('placement', $context->placement)
            ->where('is_active', true)
            ->where(static fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(static fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(static fn (Builder $query) => $query->whereIn('trigger_product_id', $context->productIds)->orWhereIn('trigger_category_id', $categoryIds))
            ->where(static fn (Builder $query) => $context->zoneId === null ? $query->whereNull('zone_id') : $query->whereNull('zone_id')->orWhere('zone_id', $context->zoneId))
            ->where(static fn (Builder $query) => $context->customerGroupId === null ? $query->whereNull('customer_group_id') : $query->whereNull('customer_group_id')->orWhere('customer_group_id', $context->customerGroupId))
            ->whereNotIn('offer_product_id', $context->productIds)
            ->whereIn('offer_product_id', DB::table('products')->where('status', 'published')->select('id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $services = DB::table('products')->whereIn('id', $offers->pluck('offer_product_id'))->where('type', ProductType::Service->value)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $slugs = Slug::query()->whereIn('product_id', $offers->pluck('offer_product_id'))->where('locale', $locale)->pluck('slug', 'product_id');
        $translations = DB::table('offer_translations')->whereIn('offer_id', $offers->pluck('id'))->orderBy('id')->get()->groupBy('offer_id');
        $items = [];

        foreach ($offers as $offer) {
            if (in_array($offer->offer_product_id, $services, true) && ! $this->serviceReaches($context)) {
                continue;
            }

            $text = $this->text($translations->get($offer->id, collect()), $locale);
            $slug = $slugs->get($offer->offer_product_id);

            if ($text === null || ! is_string($slug)) {
                continue;
            }

            $items[] = ['id' => $offer->id, 'title' => $text['title'], 'body' => $text['body'], 'url' => $this->urls->path($slug, $locale), 'discount' => $this->discountLabel($offer, $locale)];
        }

        return $items;
    }

    /**
     * @param  list<int>  $offerIds
     */
    public function recordImpressions(array $offerIds, Session $session): void
    {
        $today = now()->toDateString();
        $shown = (array) $session->get(self::SHOWN_SESSION_KEY, []);

        foreach ($offerIds as $offerId) {
            $shown[$offerId] = $today;
            $key = "offer_seen.{$today}.{$offerId}";

            if ($session->has($key)) {
                continue;
            }

            $session->put($key, true);
            $this->stats->raise($offerId, $this->baseCurrency->code(), ['impressions' => 1]);
        }

        $session->put(self::SHOWN_SESSION_KEY, $shown);
    }

    private function userIdOf(?Cart $cart): ?int
    {
        $userId = $cart->user_id ?? Auth::id();

        return $userId === null ? null : (int) $userId;
    }

    private function cartContext(Cart $cart, string $placement): OfferContext
    {
        return new OfferContext($placement, array_values($cart->items()->pluck('product_id')->map(static fn (mixed $id): int => (int) $id)->unique()->all()), $cart->zone_id, customerGroupId: $this->groups->groupIdForUser($cart->user_id));
    }

    /**
     * KMP-44: an unknown address does not block a service offer; a known one must be inside the service area.
     */
    private function serviceReaches(OfferContext $context): bool
    {
        return $context->provinceId === null || $context->districtId === null || $this->area->covers($context->provinceId, $context->districtId);
    }

    private function discountLabel(Offer $offer, string $locale): ?string
    {
        return $offer->discount_bp === null ? null : $this->formatter->percentNumber($offer->discount_bp, $locale);
    }

    /**
     * @param  Collection<int, stdClass>  $translations
     * @return array{title: string, body: string|null}|null
     */
    private function text(Collection $translations, string $locale): ?array
    {
        $row = $translations->firstWhere('locale', $locale) ?? $translations->first();

        return $row === null ? null : ['title' => (string) $row->title, 'body' => $row->body === null ? null : (string) $row->body];
    }
}
