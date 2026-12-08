<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Services\Identity\EmailKey;
use App\Services\Routing\SignedPath;
use App\Services\Routing\TokenPageUrl;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Remembers where a visitor stopped at checkout (OTM-30…32) and builds the signed, time-limited way back (OTM-36…38).
 * The recovery token is derived from the cart and the app key, so the mail can be built later while only its digest is stored.
 */
final readonly class AbandonedCheckouts
{
    private const array STEP_RANK = ['contact' => 1, 'address' => 2, 'shipping' => 3, 'payment' => 4];

    public function __construct(private AutomationSettings $settings) {}

    /**
     * Records contact details and the furthest checkout step reached; any activity re-arms an open series (OTM-34).
     */
    public function track(Cart $cart, ?string $email, ?string $phone, string $step, ?int $userId = null): void
    {
        $email = $email === null || trim($email) === '' ? null : EmailKey::of($email);
        $phone = $phone === null || trim($phone) === '' ? null : trim($phone);

        $existing = DB::table('abandoned_checkouts')->where('cart_id', $cart->id)->first();

        if ($email === null && $phone === null && $existing === null) {
            return;
        }

        $now = now();

        if ($existing === null) {
            DB::table('abandoned_checkouts')->insertOrIgnore([
                'cart_id' => $cart->id, 'user_id' => $userId, 'contact_email' => $email, 'contact_phone' => $phone, 'checkout_step' => $step,
                'last_activity_at' => $now, 'recovery_token_hash' => hash('sha256', $this->token($cart->id)), 'status' => 'open', 'created_at' => $now, 'updated_at' => $now,
            ]);

            return;
        }

        if ($existing->status === 'opted_out') {
            return;
        }

        $furthest = (self::STEP_RANK[$step] ?? 0) > (self::STEP_RANK[$existing->checkout_step] ?? 0) ? $step : $existing->checkout_step;
        DB::table('abandoned_checkouts')->where('id', $existing->id)->update([
            'contact_email' => $email ?? $existing->contact_email, 'contact_phone' => $phone ?? $existing->contact_phone, 'user_id' => $userId ?? $existing->user_id,
            'checkout_step' => $furthest, 'last_activity_at' => $now, 'status' => 'open', 'updated_at' => $now,
        ]);
    }

    public function token(int $cartId): string
    {
        return hash_hmac('sha256', 'abandoned-checkout:'.$cartId, config()->string('app.key'));
    }

    public function recoveryUrl(int $cartId, string $locale): string
    {
        $ttlDays = max(1, (int) $this->settings->abandoned_cart_link_ttl_days);

        // A commercial link says where the visit came from (notifications.md §6); the parameters are part of the signature.
        return SignedPath::make(TokenPageUrl::path('cart_recover', $locale, $this->token($cartId)), config()->array('automations.abandoned_cart_utm'), now()->addDays($ttlDays)->getTimestamp());
    }

    /**
     * Reopens the cart behind a token. A device that already holds the cart's own token keeps it. Any other device gets a new token
     * (the stored one is only a digest, so it cannot be handed out again): the last device that opened the link owns the cart.
     *
     * @param  string|null  $held  the cart cookie of the visitor who opened the link
     * @return array{cart: Cart, guest_token: string|null}|null
     */
    public function recover(string $token, ?string $held = null): ?array
    {
        $row = DB::table('abandoned_checkouts')->where('recovery_token_hash', hash('sha256', $token))->first();

        if ($row === null) {
            return null;
        }

        $cart = Cart::query()->whereKey($row->cart_id)->where('status', CartStatus::Active)->where('expires_at', '>', now())->first();

        if (! $cart instanceof Cart || ! $cart->items()->exists()) {
            return null;
        }

        DB::table('abandoned_checkouts')->where('id', $row->id)->update(['recovery_clicked_at' => now(), 'updated_at' => now()]);

        if ($cart->user_id !== null) {
            return ['cart' => $cart, 'guest_token' => null];
        }

        if ($held !== null && $cart->guest_token_hash !== null && hash_equals($cart->guest_token_hash, hash('sha256', $held))) {
            return ['cart' => $cart, 'guest_token' => $held];
        }

        $guestToken = Str::random(48);
        $cart->forceFill(['guest_token_hash' => hash('sha256', $guestToken)])->save();

        return ['cart' => $cart, 'guest_token' => $guestToken];
    }

    public function markRecovered(int $cartId, int $orderId): void
    {
        app(AbandonedCartCode::class)->close($cartId);
        DB::table('abandoned_checkouts')->where('cart_id', $cartId)->whereIn('status', ['open', 'expired'])->update(['status' => 'recovered', 'recovered_order_id' => $orderId, 'updated_at' => now()]);
    }
}
