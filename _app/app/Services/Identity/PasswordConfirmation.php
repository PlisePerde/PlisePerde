<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\User;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "Type your current password again" for a sensitive action. The check must never become a password guessing tool for a stolen
 * session, so wrong answers count per member (not per address) on one shared `forms` counter, whichever action asked (SEC-10).
 */
final readonly class PasswordConfirmation
{
    public function __construct(private RateLimits $limits) {}

    public function isBlocked(User $user): bool
    {
        return RateLimiter::tooManyAttempts($this->key($user), $this->limits->values('forms')['max']);
    }

    /**
     * The refusal of a blocked member, with how long to wait (GVN-08).
     */
    public function blockedMessage(User $user): string
    {
        return RetryAfter::append((string) __('customer.security.too_many'), $this->key($user));
    }

    /**
     * Checks the password and counts a wrong one; a right one clears the counter.
     */
    public function check(User $user, string $password): bool
    {
        if ($this->isBlocked($user)) {
            return false;
        }

        if (! Hash::check($password, (string) $user->getAuthPassword())) {
            $this->recordFailure($user);

            return false;
        }

        $this->clear($user);

        return true;
    }

    public function recordFailure(User $user): void
    {
        RateLimiter::hit($this->key($user), $this->limits->values('forms')['decay_seconds']);
    }

    public function clear(User $user): void
    {
        RateLimiter::clear($this->key($user));
    }

    private function key(User $user): string
    {
        return 'confirm-password:'.$user->getKey();
    }
}
