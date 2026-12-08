<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Services\Identity\StaffPasswordRule;
use App\Services\Security\RateLimits;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/**
 * Where a staff member chooses a password from the single-use link, under the staff password rule. Choosing it signs nobody in:
 * the next sign-in asks for the second factor as always, and every open session is closed (SecureAccountAfterPasswordReset).
 */
final class StaffResetPassword extends ResetPassword
{
    #[\Override]
    protected function getPasswordFormComponent(): TextInput
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/password-reset/reset-password.form.password.label'))
            ->password()
            ->autocomplete('new-password')
            ->revealable(filament()->arePasswordsRevealable())
            ->required()
            ->minLength(config()->integer('panel_limits.password.min_length'))
            ->rule(StaffPasswordRule::rule())
            ->helperText(StaffPasswordRule::hint())
            ->same('passwordConfirmation')
            ->validationAttribute(__('filament-panels::auth/pages/password-reset/reset-password.form.password.validation_attribute'));
    }

    /**
     * @param  int  $maxAttempts
     * @param  int  $decaySeconds
     * @param  string|null  $method
     * @param  string|null  $component
     */
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null): void
    {
        $method ??= debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'];
        $limits = app(RateLimits::class)->values('password_reset');

        parent::rateLimit($limits['max'], $limits['decay_seconds'], $method, $component);
    }

    /** One fixed id, so a repeated notice replaces the one on the screen (TD-242). */
    #[\Override]
    protected function getRateLimitedNotification(TooManyRequestsException $exception): ?Notification
    {
        return parent::getRateLimitedNotification($exception)?->id('rate-limited');
    }
}
