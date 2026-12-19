<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * Finds the cart of the current visitor: the member cart when signed in (merging a guest cart that is still in the
 * cookie), otherwise the guest cart of the cookie token. Cookie name and lifetime come from config('cart').
 */
final readonly class CurrentCart
{
    /** Session key that carries to the cart page how many lines a sign-in merge cut to the line limit (SPT-13). */
    public const string MERGE_CAPPED_SESSION_KEY = 'cart.merge_capped_lines';

    /** The request attribute that says the page shows something of the cart besides its count, so it is no page for another visitor. */
    public const string READ_ATTRIBUTE = 'cart_read';

    public function __construct(private CartService $carts, private CartMerger $merger, private Request $request) {}

    public function find(): ?Cart
    {
        $this->request->attributes->set(self::READ_ATTRIBUTE, true);

        return $this->lookUp();
    }

    /**
     * Whether the request names a guest cart; nothing is read.
     */
    public function isNamed(): bool
    {
        return $this->token() !== null;
    }

    /**
     * The service district chosen for this cart (HZM-05), null without one. The page cache asks the same before it serves a copy, so a
     * product page that starts with the district does not count as a page that shows the cart.
     *
     * @return array{int, int|null}|null province id and district id
     */
    public function serviceArea(): ?array
    {
        $cart = $this->lookUp();

        return $cart?->service_province_id === null ? null : [$cart->service_province_id, $cart->service_district_id];
    }

    private function lookUp(): ?Cart
    {
        $user = Auth::user();
        $token = $this->token();

        if ($user instanceof User) {
            $member = $this->carts->findMemberCart($user);
            $guest = $token === null ? null : $this->carts->findGuestCart($token);

            // A cart is opened for a member only to receive a guest cart; a plain read of the page never writes.
            if ($guest instanceof Cart) {
                $result = $this->merger->merge($guest, $member ?? $this->carts->startMemberCart($user, app()->getLocale()));
                $member = $result->cart;

                if ($result->cappedLines > 0 && $this->request->hasSession()) {
                    $this->request->session()->put(self::MERGE_CAPPED_SESSION_KEY, $result->cappedLines);
                }
                Cookie::queue(Cookie::forget(config()->string('cart.cookie')));
            }

            return $member;
        }

        return $token === null ? null : $this->carts->findGuestCart($token);
    }

    /**
     * The cart to write to: created on first use and, for a guest, its token queued as a cookie.
     *
     * @return array{cart: Cart, user: User|null, token: string|null}
     */
    public function forWriting(): array
    {
        $user = Auth::user();

        if ($user instanceof User) {
            return ['cart' => $this->find() ?? $this->carts->startMemberCart($user, app()->getLocale()), 'user' => $user, 'token' => null];
        }

        $existing = $this->find();
        $token = $this->token();

        if ($existing instanceof Cart && $token !== null) {
            return ['cart' => $existing, 'user' => null, 'token' => $token];
        }

        ['cart' => $cart, 'token' => $newToken] = $this->carts->startGuestCart(app()->getLocale());
        Cookie::queue(Cookie::make(config()->string('cart.cookie'), $newToken, config()->integer('cart.cookie_minutes'), '/', null, $this->request->isSecure(), true, false, 'lax'));

        return ['cart' => $cart, 'user' => null, 'token' => $newToken];
    }

    public function count(): int
    {
        $cart = $this->lookUp();

        return $cart instanceof Cart ? (int) $cart->items()->sum('quantity') : 0;
    }

    private function token(): ?string
    {
        $token = $this->request->cookie(config()->string('cart.cookie'));

        return is_string($token) && $token !== '' ? $token : null;
    }
}
