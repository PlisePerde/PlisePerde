<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\ValidConfiguration;
use App\Enums\CartStatus;
use App\Exceptions\Cart\CartNotOwnedException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Models\Zone;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Pricing\PricingService;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\CountryZones;
use App\Services\Regions\CurrentFxRate;
use App\Services\Regions\RegionEstimator;
use App\Services\Services\ServiceLines;
use App\Settings\CartSettings;
use App\Settings\PricingSettings;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Guest and member carts. Every write checks ownership, raises the version and stores a server-priced quote;
 * the client never supplies an amount (SCO-01, SCO-02, FYT-13).
 */
final readonly class CartService
{
    public function __construct(
        private BaseCurrency $baseCurrency,
        private ConfigurationHash $hashes,
        private CustomerGroupContext $groups,
        private PricingService $pricing,
        private CartSettings $settings,
        private PricingSettings $pricingSettings,
        private ServiceLines $serviceLines,
        private CartRoot $root,
        private CartRepricer $repricer,
        private CartMerger $merger,
        private CartLineQuote $quotes,
        private CartRateMemory $rateMemory,
    ) {}

    /**
     * Creates a guest cart and returns it with the plain token to put in the cookie; only its hash is stored.
     *
     * @return array{cart: Cart, token: string}
     */
    public function startGuestCart(string $locale, ?int $zoneId = null): array
    {
        $token = Str::random(48);

        return ['cart' => $this->create($locale, null, hash('sha256', $token), $this->settings->guest_ttl_days, $zoneId), 'token' => $token];
    }

    public function startMemberCart(User $user, string $locale): Cart
    {
        return $this->findMemberCart($user) ?? DB::transaction(function () use ($user, $locale): Cart {
            // Two requests of one member arriving together must not each open a cart: the member's row is the lock they queue on.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            return $this->findMemberCart($user) ?? $this->create($locale, $user->id, null, $this->settings->member_ttl_days);
        });
    }

    /**
     * The member's everyday cart if one is open; reading it never creates one (a GET writes nothing, ADR 0028).
     */
    public function findMemberCart(User $user): ?Cart
    {
        return Cart::query()->where('user_id', $user->id)->where('status', CartStatus::Active)->first();
    }

    public function findGuestCart(string $token): ?Cart
    {
        return Cart::query()->where('guest_token_hash', hash('sha256', $token))->where('status', CartStatus::Active)->where('expires_at', '>', now())->first();
    }

    public function add(Cart $cart, ValidConfiguration $configuration, ?User $actor = null, ?string $guestToken = null): CartItem
    {
        $this->assertOwner($cart, $actor, $guestToken);
        $this->warmRate($cart);

        return $this->write($cart, fn (Cart $root): CartItem => $this->upsertLine($root, $configuration));
    }

    /**
     * Saves an edited line (SHB-30): the old line leaves, the new configuration is added under its own hash (or joins the line that
     * already has it), and the services hanging on the old line move with it. Services the buyer no longer wants go.
     *
     * @param  list<int>  $droppedServiceProductIds  service products to take off the edited line
     */
    public function replaceLine(Cart $cart, CartItem $old, ValidConfiguration $configuration, array $droppedServiceProductIds = [], ?User $actor = null, ?string $guestToken = null): CartItem
    {
        $this->assertOwner($cart, $actor, $guestToken);
        abort_unless($old->cart_id === $cart->id && $old->parent_line_hash === null, 404);
        $this->warmRate($cart);

        return $this->write($cart, function (Cart $root) use ($old, $configuration, $droppedServiceProductIds): CartItem {
            $line = CartItem::query()->where('cart_id', $root->id)->whereKey($old->id)->lockForUpdate()->firstOrFail();
            $oldHash = $line->configuration_hash;
            CartItem::query()->where('cart_id', $root->id)->where('parent_line_hash', $oldHash)->whereIn('product_id', $droppedServiceProductIds)->delete();

            if ($this->hashes->of($configuration) === $oldHash) {
                $line->quantity = $configuration->quantity;
                $line->previous_unit_price_minor = null;
                $this->quotes->apply($line, $this->pricing->price($configuration, $this->groups->groupIdForCart($root->id)), $root, $configuration->product);
                $line->save();
                $saved = $line;
            } else {
                $line->delete();
                $saved = $this->upsertLine($root, $configuration);
                $this->serviceLines->move($root, $oldHash, $saved->configuration_hash);
            }

            $this->serviceLines->sync($root);

            return $saved;
        });
    }

    /**
     * Writes a new configuration of the same product and variant on a line where it stands, so the line keeps its place in the
     * cart: a sample set taking one more fabric (spec 100 §8). Nothing else in the cart can hold that configuration.
     */
    public function reconfigure(Cart $cart, CartItem $line, ValidConfiguration $configuration, ?User $actor = null, ?string $guestToken = null): CartItem
    {
        $this->assertOwner($cart, $actor, $guestToken);
        abort_unless($line->cart_id === $cart->id && $line->parent_line_hash === null && $line->product_id === $configuration->product->id && $line->variant_id === $configuration->variant->id, 404);
        $this->warmRate($cart);

        return $this->write($cart, function (Cart $root) use ($line, $configuration): CartItem {
            $item = CartItem::query()->where('cart_id', $root->id)->whereKey($line->id)->lockForUpdate()->firstOrFail();
            $item->configuration = $this->hashes->document($configuration);
            $item->configuration_hash = $this->hashes->of($configuration);
            $item->quantity = $configuration->quantity;
            $item->previous_unit_price_minor = null;
            $this->quotes->apply($item, $this->pricing->price($configuration, $this->groups->groupIdForCart($root->id)), $root, $configuration->product);
            $item->save();

            return $item;
        });
    }

    /**
     * Adds a configuration to a locked cart root: the same hash adds up to the line limit, anything else is a new line.
     */
    private function upsertLine(Cart $root, ValidConfiguration $configuration): CartItem
    {
        $breakdown = $this->pricing->price($configuration, $this->groups->groupIdForCart($root->id));
        $hash = $this->hashes->of($configuration);
        $item = CartItem::query()->where('cart_id', $root->id)->where('configuration_hash', $hash)->lockForUpdate()->first();

        if ($item instanceof CartItem) {
            $item->quantity = min($item->quantity + $configuration->quantity, $this->pricingSettings->max_quantity);
            $this->quotes->apply($item, $breakdown, $root, $configuration->product);
            $item->save();
            $this->serviceLines->sync($root);

            return $item;
        }

        $item = new CartItem([
            'configuration' => $this->hashes->document($configuration),
            'configuration_version' => ConfigurationHash::VERSION,
            'configuration_hash' => $hash,
            'width_mm' => $configuration->widthMm,
            'height_mm' => $configuration->heightMm,
            'quantity' => $configuration->quantity,
        ]);
        $item->setAttribute('cart_id', $root->id);
        $item->setAttribute('product_id', $configuration->product->id);
        $item->setAttribute('variant_id', $configuration->variant->id);
        $this->quotes->apply($item, $breakdown, $root, $configuration->product);
        $item->save();

        return $item;
    }

    /**
     * Prices every line of an open cart again with the owner's current group (B2B-22). A line whose configuration is no
     * longer valid keeps its old quote: checkout rejects it with the usual message.
     */
    public function reprice(Cart $cart): void
    {
        $this->write($cart, fn (Cart $root): int => $this->repricer->apply($root));
    }

    /**
     * Moves an open cart to another sales region in one write: the zone and its currency change, every line takes the new zone's
     * quote and the version rises once, so shipping offers of the old zone are gone (SCO-03, BLG-06).
     */
    public function moveToZone(Cart $cart, Zone $zone): void
    {
        $this->write($cart, function (Cart $root) use ($zone): void {
            DB::table('carts')->where('id', $root->id)->update(['zone_id' => $zone->id, 'currency_code' => $zone->currency_code]);
            $root->setAttribute('zone_id', $zone->id);
            $root->currency_code = $zone->currency_code;
            $this->repricer->apply($root);
        });
    }

    public function changeQuantity(Cart $cart, CartItem $item, int $quantity, ?User $actor = null, ?string $guestToken = null): void
    {
        $this->assertOwner($cart, $actor, $guestToken);
        abort_unless($item->cart_id === $cart->id, 404);

        $this->write($cart, function (Cart $root) use ($item, $quantity): void {
            if ($quantity <= 0) {
                $item->delete();
            } else {
                $item->update(['quantity' => min($quantity, $this->pricingSettings->max_quantity)]);
            }

            $this->serviceLines->sync($root);
        });
    }

    /**
     * The customer's own name for the place of a line ("Living room, left"); it travels with the line to the order.
     */
    public function nameRoom(Cart $cart, CartItem $item, ?string $name, ?User $actor = null, ?string $guestToken = null): void
    {
        $this->assertOwner($cart, $actor, $guestToken);
        abort_unless($item->cart_id === $cart->id && $item->parent_line_hash === null, 404);
        $this->write($cart, static function () use ($item, $name): void {
            $item->update(['room_label' => $name === null || trim($name) === '' ? null : trim($name)]);
        });
    }

    /**
     * Takes the installation and measurement lines out of the cart, e.g. when the delivery address is outside their area (HZM-06).
     */
    public function removeServices(Cart $cart, ?User $actor = null, ?string $guestToken = null): void
    {
        $this->assertOwner($cart, $actor, $guestToken);

        $this->write($cart, static function (Cart $root): void {
            CartItem::query()->where('cart_id', $root->id)->whereNotNull('parent_line_hash')->get()->each->delete();
        });
    }

    public function setNote(Cart $cart, ?string $note, ?User $actor = null, ?string $guestToken = null): void
    {
        $this->assertOwner($cart, $actor, $guestToken);
        $note = $note === null || trim($note) === '' ? null : trim($note);

        $this->write($cart, static function (Cart $root) use ($note): void {
            DB::table('carts')->where('id', $root->id)->update(['customer_note' => $note]);
        });
    }

    /**
     * Moves the guest cart into the member cart at sign-in: equal configurations add up, the guest cart is closed (T-2.6.03).
     */
    public function merge(Cart $guest, Cart $member): Cart
    {
        return $this->merger->merge($guest, $member)->cart;
    }

    /**
     * The cart takes the language its buyer is reading, so the order, its contract texts and its mails use it (YSL-23).
     */
    public function useLocale(Cart $cart, string $locale): void
    {
        if ($cart->locale === $locale || $cart->status !== CartStatus::Active) {
            return;
        }

        $this->root->write($cart, static fn (): null => null, ['locale' => $locale]);
    }

    /**
     * Every write renews the lifetime (SPT-12, Q-55: 30 days for guests, 90 for members) and remembers the rate the cart is now
     * priced with (BLG-19).
     *
     * @template T
     *
     * @param  Closure(Cart): T  $change
     * @return T
     */
    private function write(Cart $cart, Closure $change): mixed
    {
        $ttlDays = $cart->user_id === null ? $this->settings->guest_ttl_days : $this->settings->member_ttl_days;

        return $this->root->write($cart, function (Cart $root) use ($change): mixed {
            $result = $change($root);
            $this->rateMemory->remember($root->id);

            return $result;
        }, ['expires_at' => now()->addDays($ttlDays)]);
    }

    private function create(string $locale, ?int $userId, ?string $tokenHash, int $ttlDays, ?int $zoneId = null): Cart
    {
        $zone = ($zoneId === null ? null : Zone::query()->find($zoneId)) ?? app(RegionEstimator::class)->zone() ?? app(CountryZones::class)->home() ?? Zone::query()->where('is_active', true)->orderBy('id')->firstOrFail();

        $cart = new Cart(['user_id' => $userId, 'guest_token_hash' => $tokenHash, 'currency_code' => $zone->currency_code, 'locale' => $locale, 'status' => CartStatus::Active, 'version' => 1, 'expires_at' => now()->addDays($ttlDays)]);
        $cart->setAttribute('zone_id', $zone->id);
        $cart->save();

        return $cart;
    }

    /**
     * A customer who adds to the cart in a foreign currency finds the exchange rate already current (BLG-14).
     */
    private function warmRate(Cart $cart): void
    {
        $currency = (string) $cart->currency_code;

        if ($currency !== $this->baseCurrency->code()) {
            app(CurrentFxRate::class)->warm($currency);
        }
    }

    private function assertOwner(Cart $cart, ?User $actor, ?string $guestToken): void
    {
        $owns = ($actor instanceof User && $cart->user_id === $actor->id)
            || ($guestToken !== null && $cart->guest_token_hash !== null && hash_equals($cart->guest_token_hash, hash('sha256', $guestToken)));

        if (! $owns || $cart->status !== CartStatus::Active) {
            throw new CartNotOwnedException('This cart does not belong to the caller.');
        }
    }
}
