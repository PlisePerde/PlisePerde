<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Data\Pricing\PriceRequest;
use App\Data\Services\ServiceOffer;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart\CartLineQuote;
use App\Services\Cart\CartRoot;
use App\Services\Cart\ConfigurationHash;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Localization\Locales;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PricingService;
use App\Settings\PricingSettings;
use App\Settings\ServiceSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Installation and on-site measurement bought together with a made-to-measure line (HZM-09..HZM-12). A service line is an ordinary
 * cart line of a service product that points at its parent line by `parent_line_hash`, so the cart, price and order machinery
 * stays one. One rule fixes its quantity from the parent (installation: per unit, measurement: once per line); the same rule runs
 * when the parent changes or carts merge, so the two can never drift apart. The service area is checked on reference-data ids.
 */
final readonly class ServiceLines
{
    public function __construct(
        private ServiceSettings $settings,
        private ServiceArea $area,
        private ConfigurationValidator $validator,
        private PricingService $pricing,
        private ConfigurationHash $hashes,
        private CustomerGroupContext $groups,
        private PricingSettings $pricingSettings,
        private CartRoot $root,
        private CartLineQuote $quotes,
    ) {}

    /**
     * @return list<ServiceOffer> the services switched on and set up; unavailable ones carry the reason
     */
    public function offers(?int $provinceId, ?int $districtId, ?int $groupId = null): array
    {
        $offers = [];

        foreach (['installation' => [$this->settings->installation_enabled, $this->settings->installation_product_id, true], 'measurement' => [$this->settings->measurement_enabled, $this->settings->measurement_product_id, false]] as $kind => [$enabled, $productId, $perUnit]) {
            $product = $enabled && $productId !== null ? Product::query()->whereKey($productId)->first() : null;

            if (! $product instanceof Product || $product->type !== ProductType::Service || $product->status !== PublicationStatus::Published) {
                continue;
            }

            try {
                $price = $this->pricing->price($this->validator->validate(new PriceRequest($product->id, $this->variantId($product), null, null, [], 1)), $groupId);
            } catch (InvalidConfigurationException) {
                continue;
            }

            $reason = $provinceId === null || $districtId === null ? 'select_district' : ($this->area->covers($provinceId, $districtId) ? null : 'outside_area');
            $offers[] = new ServiceOffer($kind, $product->id, (string) ($product->translated('name', app()->getLocale()) ?? $product->translated('name', app(Locales::class)->default()->code) ?? $kind), $price->unitNetMinor, $perUnit, $reason === null, $reason, $price->enteredUnitMinor);
        }

        return $offers;
    }

    /**
     * Adds the chosen services under a parent line. A service that is not offered for this address is refused, whatever the browser sent.
     *
     * @param  list<string>  $kinds
     * @return list<CartItem>
     */
    public function attach(Cart $cart, CartItem $parent, array $kinds, ?int $provinceId, ?int $districtId): array
    {
        return $this->root->write($cart, function (Cart $root) use ($parent, $kinds, $provinceId, $districtId): array {
            $added = [];
            $groupId = $this->groups->groupIdForCart($root->id);

            foreach ($this->offers($provinceId, $districtId, $groupId) as $offer) {
                if (! in_array($offer->kind, $kinds, true) || ! $offer->available) {
                    continue;
                }

                $added[] = $this->line($root, $parent, $offer, $groupId);
            }

            // The place the services were checked for travels with the cart to the checkout, which checks the address again (HZM-05).
            if ($added !== []) {
                DB::table('carts')->where('id', $root->id)->update(['service_province_id' => $provinceId, 'service_district_id' => $districtId]);
            }

            return $added;
        });
    }

    /**
     * Moves the services of an edited line onto the line that replaces it (SHB-30). A service the target line already has is not
     * doubled. Call inside the cart root write.
     */
    public function move(Cart $cart, string $fromHash, string $toHash): void
    {
        foreach (CartItem::query()->where('cart_id', $cart->id)->where('parent_line_hash', $fromHash)->get() as $line) {
            $hash = $this->lineHash($toHash, $line->product_id);

            if (CartItem::query()->where('cart_id', $cart->id)->where('configuration_hash', $hash)->exists()) {
                $line->delete();

                continue;
            }

            $line->update(['parent_line_hash' => $toHash, 'configuration_hash' => $hash]);
        }
    }

    private function lineHash(string $parentHash, int $serviceProductId): string
    {
        return hash('sha256', $parentHash.'|service|'.$serviceProductId);
    }

    /**
     * Sets every service line of the cart to the quantity its parent calls for and removes the ones whose parent is gone.
     */
    public function sync(Cart $cart): void
    {
        foreach (CartItem::query()->where('cart_id', $cart->id)->whereNotNull('parent_line_hash')->get() as $line) {
            $parent = CartItem::query()->where('cart_id', $cart->id)->where('configuration_hash', $line->parent_line_hash)->first();

            if (! $parent instanceof CartItem) {
                $line->delete();

                continue;
            }

            $quantity = $this->quantityFor($line->product_id, $parent->quantity);

            if ($line->quantity !== $quantity) {
                $line->update(['quantity' => $quantity]);
            }
        }
    }

    /**
     * Installation follows the parent's quantity (per window); measurement is one visit per line.
     */
    public function quantityFor(int $serviceProductId, int $parentQuantity): int
    {
        return $serviceProductId === $this->settings->installation_product_id ? min($parentQuantity, $this->pricingSettings->max_quantity) : 1;
    }

    /**
     * Whether every service line of the cart can still be delivered to this address (HZM-06).
     */
    public function coveredAt(Cart $cart, ?int $provinceId, ?int $districtId): bool
    {
        return ! $this->hasServiceLine($cart) || $this->area->covers($provinceId, $districtId);
    }

    /**
     * Every line that sells a service, whether it hangs on a product line or was bought on its own from its product page.
     */
    public function hasServiceLine(Cart $cart): bool
    {
        return CartItem::query()->where('cart_id', $cart->id)->whereIn('product_id', Product::query()->where('type', ProductType::Service)->select('id'))->exists();
    }

    private function line(Cart $cart, CartItem $parent, ServiceOffer $offer, ?int $groupId): CartItem
    {
        $product = Product::query()->findOrFail($offer->productId);
        $configuration = $this->validator->validate(new PriceRequest($product->id, $this->variantId($product), null, null, [], $this->quantityFor($product->id, $parent->quantity)));
        $hash = $this->lineHash($parent->configuration_hash, $product->id);
        $existing = CartItem::query()->where('cart_id', $cart->id)->where('configuration_hash', $hash)->first();

        if ($existing instanceof CartItem) {
            return $existing;
        }

        $item = new CartItem([
            'configuration' => $this->hashes->document($configuration), 'configuration_version' => ConfigurationHash::VERSION, 'configuration_hash' => $hash,
            'parent_line_hash' => $parent->configuration_hash, 'width_mm' => null, 'height_mm' => null, 'quantity' => $configuration->quantity,
        ]);
        $item->setAttribute('cart_id', $cart->id);
        $item->setAttribute('product_id', $product->id);
        $item->setAttribute('variant_id', $configuration->variant->id);
        $this->quotes->apply($item, $this->pricing->price($configuration, $groupId), $cart, $product);

        try {
            $item->save();
        } catch (UniqueConstraintViolationException) {
            // A parallel attach won the unique (cart, line hash) key; the line it made is the one line there is.
            return CartItem::query()->where('cart_id', $cart->id)->where('configuration_hash', $hash)->firstOrFail();
        }

        return $item;
    }

    private function variantId(Product $product): ?int
    {
        $id = ProductVariant::query()->where('product_id', $product->id)->where('status', 'active')->orderBy('id')->value('id');

        return $id === null ? null : (int) $id;
    }
}
