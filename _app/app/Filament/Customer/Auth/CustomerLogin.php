<?php

declare(strict_types=1);

namespace App\Filament\Customer\Auth;

use App\Enums\LoginIdentifierType;
use App\Enums\OtpResult;
use App\Enums\StaffRole;
use App\Filament\Auth\Concerns\UsesConfiguredRateLimit;
use App\Filament\Customer\Concerns\RemembersShopHome;
use App\Jobs\SendLoginCode;
use App\Models\User;
use App\Services\Identity\LoginCodeFeedback;
use App\Services\Identity\LoginIdentifierDetector;
use App\Services\Identity\OtpService;
use App\Services\Identity\SignInAttemptLimiter;
use App\Services\Identity\SignInContext;
use App\Services\Identity\UnknownAccountPasswordCheck;
use App\Services\Security\RateLimits;
use App\Settings\MessagingSettings;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * The customer sign-in at /giris/ (docs/06-panels/blueprints/customer-login.md): one field for e-mail, phone or dealer code
 * (CP-07), then a password or a one-time code (CP-11). Every failure says the same "Bilgiler hatalı." (CP-08, ERR-08), and
 * asking for a code answers the same whether or not the account exists (MUS-60). The code path never skips a second factor: an
 * account that has one must use its password.
 */
final class CustomerLogin extends Login
{
    use RemembersShopHome;
    use UsesConfiguredRateLimit;

    public string $mode = 'password';

    public bool $codeSent = false;

    #[\Override]
    public function mount(): void
    {
        $this->returnToTheShopInThisLanguage(Filament::auth()->check());
        parent::mount();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent()->visible(fn (): bool => $this->mode === 'password'),
            TextInput::make('code')->label(__('customer.login.code'))->required()->inputMode('numeric')->regex('/^\d{6}$/')->length(6)->autocomplete('one-time-code')->visible(fn (): bool => $this->mode === 'code' && $this->codeSent),
            $this->getRememberFormComponent(),
            Actions::make([
                Action::make('toggleMode')->link()->label(fn (): string => $this->mode === 'password' ? (string) __('customer.login.use_code') : (string) __('customer.login.use_password'))->action(fn () => $this->switchMode()),
            ]),
        ]);
    }

    /**
     * Password and one-time code are two ways into the same account; switching keeps what the visitor typed in the identifier box.
     */
    public function switchMode(): void
    {
        $this->mode = $this->mode === 'password' ? 'code' : 'password';
        $this->codeSent = false;
        $this->form->fill(['email' => $this->data['email'] ?? '']);
    }

    protected function getEmailFormComponent(): TextInput
    {
        return TextInput::make('email')->label(__('customer.login.identifier'))->required()->maxLength(254)->autocomplete('username')->extraInputAttributes(['autocapitalize' => 'none', 'spellcheck' => 'false'])->autofocus();
    }

    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')->label(fn (): string => $this->mode === 'code' && ! $this->codeSent ? (string) __('customer.login.send_code') : (string) __('filament-panels::auth/pages/login.form.actions.authenticate.label'))->submit('authenticate');
    }

    public function authenticate(): ?LoginResponse
    {
        if ($this->mode === 'code') {
            $response = $this->authenticateWithCode();
        } else {
            $response = parent::authenticate();

            if ($response instanceof LoginResponse) {
                app(SignInAttemptLimiter::class)->forgiveAddress((string) ($this->data['email'] ?? ''), request()->ip());
            }
        }

        $this->returnToTheShopInThisLanguage($response instanceof LoginResponse);

        return $response;
    }

    /**
     * The password path: the typed identifier is turned into the account's e-mail, so Filament's own checks, timing padding,
     * second-factor challenge and failed-login event all apply unchanged.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $identifier = (string) ($data['email'] ?? '');
        app(SignInContext::class)->remember($identifier);
        $this->assertNotThrottled($identifier);

        $user = app(LoginIdentifierDetector::class)->find($identifier);

        // A staff account may sign in here as a member; it opens no staff screen (ADR-0747). Sign-in by code stays closed to it.
        $member = $user instanceof User;

        if (! $member) {
            app(UnknownAccountPasswordCheck::class)->spend((string) ($data['password'] ?? ''));
        }

        return ['email' => $member ? $user->email : '', 'password' => (string) ($data['password'] ?? '')];
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages(['data.email' => __('auth.failed')]);
    }

    protected function rateLimiterName(): string
    {
        return 'login_ip';
    }

    private function authenticateWithCode(): ?LoginResponse
    {
        $addressLimit = app(RateLimits::class)->values($this->rateLimiterName());

        try {
            $this->rateLimit($addressLimit['max'], $addressLimit['decay_seconds']);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $identifier = (string) $data['email'];
        app(SignInContext::class)->remember($identifier);

        $detected = app(LoginIdentifierDetector::class)->detect($identifier);

        // With text messages off, a phone number cannot receive a code: the page says so instead of claiming it was sent. It says it for
        // every number, so it tells nothing about accounts.
        if ($detected?->type === LoginIdentifierType::Phone && app(MessagingSettings::class)->sms_otp_enabled !== true) {
            throw ValidationException::withMessages(['data.email' => __('customer_identity.sms_code_off')]);
        }

        $this->assertNotThrottled($identifier);

        $user = app(LoginIdentifierDetector::class)->find($identifier);

        if (! $this->codeSent) {
            app(LoginCodeFeedback::class)->codeRequested($identifier, request()->ip());
            $this->sendCode($user, $detected?->type);

            return null;
        }

        try {
            $response = $this->verifyCode($user, $detected?->type, (string) ($data['code'] ?? ''), (bool) ($data['remember'] ?? false));
        } catch (ValidationException $exception) {
            $this->explainWrongCode($identifier);

            throw $exception;
        }

        app(SignInAttemptLimiter::class)->forgiveAddress($identifier, request()->ip());

        return $response;
    }

    private function sendCode(?User $user, ?LoginIdentifierType $type): void
    {
        $this->codeSent = true;

        if ($user instanceof User) {
            [$channel, $recipient] = $this->channelFor($user, $type);

            if ($channel !== null) {
                SendLoginCode::dispatch($channel, $recipient, app()->getLocale(), $user->id, request()->ip());
            }
        }

        Notification::make()->success()->title(__('customer.login.code_sent'))->send();
    }

    private function verifyCode(?User $user, ?LoginIdentifierType $type, string $code, bool $remember): LoginResponse
    {
        if (! $user instanceof User || $this->hasSecondFactor($user) || $user->hasAnyRole(StaffRole::names())) {
            $this->failCodeSignIn($user);
        }

        [$channel, $recipient] = $this->channelFor($user, $type);

        if ($channel === null || app(OtpService::class)->verify('login', $channel, $recipient, $code) !== OtpResult::Verified) {
            $this->failCodeSignIn($user);
        }

        $user->forceFill($channel === 'sms' ? ['phone_verified_at' => $user->phone_verified_at ?? now()] : ['email_verified_at' => $user->email_verified_at ?? now()])->save();
        Filament::auth()->login($user, $remember);
        session()->regenerate();

        return app(LoginResponse::class);
    }

    /**
     * A refused code is a failed sign-in like a wrong password, so it reaches the audit log and the burst metric (CP-08).
     */
    private function failCodeSignIn(?User $user): never
    {
        event(new Failed(Filament::getAuthGuard(), $user, ['email' => (string) ($this->data['email'] ?? '')]));

        $this->throwFailureValidationException();
    }

    /**
     * After the last allowed try the visitor hears that the code is gone and when the next one can be asked for
     * (error-empty-states.md, too many attempts). The message never depends on whether an account exists.
     */
    private function explainWrongCode(string $identifier): void
    {
        $feedback = app(LoginCodeFeedback::class);

        if (! $feedback->wrongCode($identifier, request()->ip())) {
            return;
        }

        $seconds = $feedback->secondsUntilNextCode($identifier, request()->ip());

        throw ValidationException::withMessages(['data.code' => $seconds > 0
            ? __('storefront_states.otp_too_many_wait', ['seconds' => $seconds])
            : __('storefront_states.otp_too_many')]);
    }

    /**
     * @return array{0: 'email'|'sms'|null, 1: string}
     */
    private function channelFor(User $user, ?LoginIdentifierType $type): array
    {
        if ($type === LoginIdentifierType::Phone) {
            return app(MessagingSettings::class)->sms_otp_enabled === true && $user->phone !== null ? ['sms', (string) $user->phone] : [null, ''];
        }

        return $user->email_key === null ? [null, ''] : ['email', (string) $user->email_key];
    }

    private function hasSecondFactor(User $user): bool
    {
        return $user->app_authentication_secret !== null || (bool) $user->has_email_authentication;
    }

    /**
     * A full counter refuses the try, is recorded as a lockout and says how long to wait (MUS-27). The counter is per typed identifier
     * whether or not it belongs to anyone, so the wait reveals nothing about accounts.
     */
    private function assertNotThrottled(string $identifier): void
    {
        $wait = app(SignInAttemptLimiter::class)->attempt($identifier, request()->ip());

        if ($wait === null) {
            return;
        }

        event(new Lockout(request()));

        throw ValidationException::withMessages(['data.email' => __('customer_identity.sign_in_throttled', ['seconds' => $wait])]);
    }
}
