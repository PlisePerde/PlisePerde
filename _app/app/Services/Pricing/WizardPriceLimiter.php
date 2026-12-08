<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Services\Security\RateLimits;
use Illuminate\Support\Facades\RateLimiter;

/**
 * How often one visitor may have the wizard price a configuration (`wizard_price` limiter).
 */
final readonly class WizardPriceLimiter
{
    public function __construct(private RateLimits $limits) {}

    /** Counts one priced render; false once the limit is used up. */
    public function attempt(string $ip, string $sessionId): bool
    {
        $limit = $this->limits->values('wizard_price');
        $key = 'wizard-price:'.$ip.':'.$sessionId;

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            return false;
        }

        RateLimiter::hit($key, $limit['decay_seconds']);

        return true;
    }
}
