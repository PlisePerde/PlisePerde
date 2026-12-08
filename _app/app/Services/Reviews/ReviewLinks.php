<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Models\Order;
use App\Services\Routing\SiteUrl;
use App\Services\Routing\StorePages;
use App\Settings\AutomationSettings;
use Illuminate\Http\Request;

/**
 * Time-limited, review-only address for the review form (YRM-04, YRM-06). The signature covers the scope "review", the
 * canonical path and the expiry, so an order-page link cannot open this form and the reverse. Signed here, not with
 * Laravel's URL signer, because that one drops the trailing slash this site's addresses end with (YON-06).
 */
final readonly class ReviewLinks
{
    public function __construct(private AutomationSettings $settings) {}

    public function signed(Order $order): string
    {
        $path = $this->path($order->locale, $order->public_id);
        $expires = now()->addDays($this->ttlDays())->getTimestamp();

        return SiteUrl::to($path.'?expires='.$expires.'&signature='.$this->signature($path, $expires));
    }

    public function expiry(Request $request): ?int
    {
        $expires = (int) $request->query('expires');
        $signature = (string) $request->query('signature');
        $path = '/'.trim($request->path(), '/').'/';

        return $expires > now()->getTimestamp() && hash_equals($this->signature($path, $expires), $signature) ? $expires : null;
    }

    /**
     * The signed address of the same review form under another path (its version in another language), with the same expiry;
     * null when the request carries no valid signature.
     */
    public function reissued(Request $request, string $path): ?string
    {
        $expires = $this->expiry($request);

        return $expires === null ? null : $path.'?expires='.$expires.'&signature='.$this->signature($path, $expires);
    }

    private function ttlDays(): int
    {
        return $this->settings->review_link_ttl_days ?? config()->integer('automations.review_link_ttl_days_fallback');
    }

    private function path(string $locale, string $publicId): string
    {
        return app(StorePages::class)->pathWithId('review.form', $publicId, $locale);
    }

    private function signature(string $path, int $expires): string
    {
        return hash_hmac('sha256', 'review|'.$path.'|'.$expires, config()->string('app.key'));
    }
}
