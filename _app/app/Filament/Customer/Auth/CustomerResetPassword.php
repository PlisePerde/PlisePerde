<?php

declare(strict_types=1);

namespace App\Filament\Customer\Auth;

use App\Filament\Customer\Concerns\RemembersShopHome;
use App\Services\Security\RateLimits;
use Filament\Auth\Http\Responses\Contracts\PasswordResetResponse;
use Filament\Auth\Pages\PasswordReset\ResetPassword;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Exposed;
use SensitiveParameter;

/**
 * Filament's page for the new password, with the component limit read from `security.rate_limits.password_reset` (SEC-17). The link is
 * signed, single-use and expiring; a reset closes every other session (SecureAccountAfterPasswordReset).
 */
final class CustomerResetPassword extends ResetPassword
{
    use RemembersShopHome;

    /**
     * A member who is already signed in is sent back to the shop in the language of the page they asked for.
     */
    #[\Override]
    public function mount(?string $email = null, #[SensitiveParameter] ?string $token = null): void
    {
        $this->returnToTheShopInThisLanguage(Filament::auth()->check());
        parent::mount($email, $token);
    }

    /**
     * A form the member got wrong (empty, passwords not matching) is answered with its errors before the attempt quota is
     * touched, so two typing mistakes never lock a member out of a valid link.
     */
    #[Exposed]
    public function resetPassword(): ?PasswordResetResponse
    {
        $this->form->validate();

        return parent::resetPassword();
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
}
