<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Wrong coupon codes count against the visitor's IP address and against their session, each with the `coupon` limit
 * (SPT-32, KMP-37, security.rate_limits.coupon), so neither a new session nor a shared address opens a way to guess codes.
 */
final readonly class CouponAttempts
{
    public function __construct(private RateLimits $limits) {}

    public function exhausted(string $ip, string $sessionId): bool
    {
        $max = $this->limits->values('coupon')['max'];

        return array_any($this->keys($ip, $sessionId), static fn (string $key): bool => RateLimiter::tooManyAttempts($key, $max));
    }

    /**
     * The refusal of a visitor with too many wrong codes, with how long to wait (GVN-08).
     */
    public function refusalMessage(string $ip, string $sessionId): string
    {
        $keys = $this->keys($ip, $sessionId);
        usort($keys, static fn (string $a, string $b): int => RateLimiter::availableIn($b) <=> RateLimiter::availableIn($a));

        return RetryAfter::append((string) __('store.checkout.too_many'), $keys[0]);
    }

    public function record(string $ip, string $sessionId): void
    {
        $decay = $this->limits->values('coupon')['decay_seconds'];

        foreach ($this->keys($ip, $sessionId) as $key) {
            RateLimiter::hit($key, $decay);
        }
    }

    /**
     * @return list<string>
     */
    private function keys(string $ip, string $sessionId): array
    {
        return ['coupon:'.$ip, 'coupon:session:'.hash('sha256', $sessionId)];
    }
}
