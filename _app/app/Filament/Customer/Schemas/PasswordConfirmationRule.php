<?php

declare(strict_types=1);

namespace App\Filament\Customer\Schemas;

use App\Models\User;
use App\Services\Identity\PasswordConfirmation;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * The "current password" form rule of a sensitive customer action: the per-member counter of PasswordConfirmation applies, so a
 * stolen session cannot be used to guess the password.
 */
final class PasswordConfirmationRule
{
    public static function make(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $user = Auth::user();
            $confirmation = app(PasswordConfirmation::class);

            if (! $user instanceof User) {
                $fail((string) __('customer_identity.password_confirm_wrong'));

                return;
            }

            if ($confirmation->isBlocked($user)) {
                $fail((string) __('customer_identity.password_confirm_blocked'));

                return;
            }

            if (! $confirmation->check($user, (string) $value)) {
                $fail((string) __('customer_identity.password_confirm_wrong'));
            }
        };
    }
}
