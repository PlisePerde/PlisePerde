<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Order;
use App\Services\Routing\SiteUrl;
use App\Services\Routing\StorePages;
use App\Settings\OrderSettings;
use Illuminate\Http\Request;

/**
 * Time-limited signed address of an order page for guests (orders.guest_link_ttl_days). Members open it by ownership.
 * Laravel's signed URLs are signed without the trailing slash this site's addresses end with, so the signature is made
 * over the canonical path and the expiry here (YON-06).
 */
final readonly class OrderLinks
{
    public function __construct(private OrderSettings $settings) {}

    public function signed(Order $order, ?int $ttlDays = null): string
    {
        $path = $this->path($order);
        $expires = now()->addDays($ttlDays ?? $this->settings->guest_link_ttl_days)->getTimestamp();

        return SiteUrl::to($path.'?expires='.$expires.'&signature='.$this->signature($path, $expires));
    }

    /**
     * A signed, time-limited address of another page of this order (e.g. the card payment page), for guests.
     */
    public function signedPage(Order $order, string $pageKey): string
    {
        $path = app(StorePages::class)->pathWithId($pageKey, $order->public_id, $order->locale);
        $expires = now()->addDays($this->settings->guest_link_ttl_days)->getTimestamp();

        return SiteUrl::to($path.'?expires='.$expires.'&signature='.$this->signature($path, $expires));
    }

    public function isValid(Request $request): bool
    {
        $expiresQuery = $request->query('expires');
        $signature = $request->query('signature');

        if (! is_string($expiresQuery) || ! is_string($signature)) {
            return false;
        }

        $expires = (int) $expiresQuery;

        return $expires > now()->getTimestamp() && hash_equals($this->signature('/'.trim($request->path(), '/').'/', $expires), $signature);
    }

    /**
     * A link whose signature is right but whose time has passed: the visitor gets the lookup page with an explanation (ERR, page-map.md §6).
     */
    public function isExpired(Request $request): bool
    {
        $expiresQuery = $request->query('expires');
        $signature = $request->query('signature');

        if (! is_string($expiresQuery) || ! is_string($signature)) {
            return false;
        }

        $expires = (int) $expiresQuery;

        return $expires <= now()->getTimestamp() && hash_equals($this->signature('/'.trim($request->path(), '/').'/', $expires), $signature);
    }

    /**
     * The signed address of the same order page under another path (its version in another language), with the same expiry;
     * null when the request carries no signature this site made. An expired link stays expired.
     */
    public function reissued(Request $request, string $path): ?string
    {
        if (! $this->isValid($request) && ! $this->isExpired($request)) {
            return null;
        }

        $expires = (int) $request->query('expires');

        return $path.'?expires='.$expires.'&signature='.$this->signature($path, $expires);
    }

    private function path(Order $order): string
    {
        return app(StorePages::class)->pathWithId('order.thanks', $order->public_id, $order->locale);
    }

    private function signature(string $path, int $expires): string
    {
        return hash_hmac('sha256', $path.'|'.$expires, config()->string('app.key'));
    }
}
