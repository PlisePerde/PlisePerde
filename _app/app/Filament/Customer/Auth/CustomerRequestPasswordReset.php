<?php

declare(strict_types=1);

namespace App\Filament\Customer\Auth;

use App\Filament\Customer\Concerns\RemembersShopHome;
use App\Filament\Support\ExpiredResetLink;
use App\Jobs\SendPasswordResetLink;
use App\Services\Identity\IdentifierDigest;
use App\Services\Identity\PhoneDefaultCountry;
use App\Services\Security\RateLimits;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

/**
 * /sifremi-unuttum/ (docs/06-panels/blueprints/customer-login.md): asks by e-mail, phone or dealer code and answers every request the
 * same way (SEC-13, MUS-65). The lookup and the message happen in a queued job; the limits come from `security.rate_limits` and count
 * the normalized identifier and the address, never whether an account exists.
 */
final class CustomerRequestPasswordReset extends RequestPasswordReset
{
    use RemembersShopHome;

    private const int MAX_EMAIL_LENGTH = 254;

    /**
     * An expired reset link brings the visitor here with the address already filled in (error-empty-states.md, expired links).
     * The value only fills the field: the same rules and rate limit apply when it is sent.
     */
    #[\Override]
    public function mount(): void
    {
        $this->returnToTheShopInThisLanguage(Filament::auth()->check());
        parent::mount();

        $email = session()->get(ExpiredResetLink::EMAIL, request()->query('email'));

        if (is_string($email) && strlen($email) <= self::MAX_EMAIL_LENGTH && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $this->form->fill(['email' => $email]);
        }
    }

    #[Exposed]
    public function request(): void
    {
        $identifier = (string) ($this->form->getState()['email'] ?? '');
        $wait = $this->waitSeconds($identifier);

        if ($wait !== null) {
            Notification::make()->danger()->title(__('customer_identity.reset_throttled', ['seconds' => $wait]))->send();

            return;
        }

        SendPasswordResetLink::dispatch($identifier, app(PhoneDefaultCountry::class)->code());

        $this->getSentNotification(Password::RESET_LINK_SENT)?->send();
        $this->form->fill();
    }

    protected function getEmailFormComponent(): TextInput
    {
        return TextInput::make('email')->label(__('customer.login.identifier'))->required()->maxLength(254)->autocomplete('username')->extraInputAttributes(['autocapitalize' => 'none', 'spellcheck' => 'false'])->autofocus();
    }

    /**
     * Counts the request, or says how long to wait while either counter is full.
     */
    private function waitSeconds(string $identifier): ?int
    {
        $limits = app(RateLimits::class);
        $counters = [
            'password-reset:'.app(IdentifierDigest::class)->of($identifier).'|'.request()->ip() => $limits->values('password_reset'),
            'password-reset-ip:'.request()->ip() => $limits->values('password_reset_ip'),
        ];

        foreach ($counters as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
                return max(1, RateLimiter::availableIn($key));
            }
        }

        foreach ($counters as $key => $limit) {
            RateLimiter::hit($key, $limit['decay_seconds']);
        }

        return null;
    }
}
