<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Illuminate\Validation\Rules\Password;

/**
 * Adds the breached-password lookup to a password rule (ADR 0320). Every rule a person chooses a password under goes through
 * here, so the lookup is switched in one place.
 */
final class BreachedPasswords
{
    public static function guard(Password $rule): Password
    {
        return config()->boolean('security.password.breach_check') ? $rule->uncompromised() : $rule;
    }
}
