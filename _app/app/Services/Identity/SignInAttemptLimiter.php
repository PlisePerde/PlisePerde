<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Services\Security\RateLimits;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The two sign-in counters of one typed identifier, both from `security.rate_limits` (SEC-11, MUS-27), shared by the customer and the
 * staff door. From one address an identifier takes `login` tries a window, so a stranger who keeps typing a member's address only blocks
 * himself. Across all addresses it takes the larger `login_identifier` ceiling, which stops guessing from many machines at once.
 */
final readonly class SignInAttemptLimiter
{
    public function __construct(private RateLimits $limits, private SignInThrottleKeys $keys) {}

    /**
     * Counts one try, or says how many seconds are left to wait when a counter is already full (nothing is counted then).
     */
    public function attempt(string $identifier, ?string $ip): ?int
    {
        $perAddress = $this->limits->values('login');
        $everywhere = $this->limits->values('login_identifier');
        $addressKey = $this->keys->perAddress($identifier, $ip);
        $allKey = $this->keys->everywhere($identifier);

        $wait = [];

        if (RateLimiter::tooManyAttempts($addressKey, $perAddress['max'])) {
            $wait[] = RateLimiter::availableIn($addressKey);
        }

        if (RateLimiter::tooManyAttempts($allKey, $everywhere['max'])) {
            $wait[] = RateLimiter::availableIn($allKey);
        }

        if ($wait !== []) {
            return max(1, ...$wait);
        }

        RateLimiter::hit($addressKey, $perAddress['decay_seconds']);
        RateLimiter::hit($allKey, $everywhere['decay_seconds']);

        return null;
    }

    /**
     * A successful sign-in forgives the earlier typing slips of this address, so the member's own good attempts never count towards a
     * lock-out. The all-addresses ceiling stays: it exists for guessing from many machines.
     */
    public function forgiveAddress(string $identifier, ?string $ip): void
    {
        RateLimiter::clear($this->keys->perAddress($identifier, $ip));
    }
}
