<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use App\Filament\Auth\Concerns\UsesConfiguredRateLimit;
use App\Services\Identity\SignInAttemptLimiter;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Validation\ValidationException;

/**
 * The staff sign-in: Filament's own page with the limits of the security setting, counted per typed address too (SEC-10, SEC-11), so a
 * guess from many machines against one staff account is stopped. A refused sign-in answers with the one neutral sentence "Bilgiler hatalı."
 * (SEC-13).
 */
final class AdminLogin extends Login
{
    use UsesConfiguredRateLimit;

    /** Under the form: what to do when the password is forgotten and the link on the form cannot help. */
    #[\Override]
    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);

        return $content->components([
            ...$content->getComponents(withHidden: true),
            Text::make(__('staff_access.forgot_hint'))->visible(fn (): bool => blank($this->userUndertakingMultiFactorAuthentication)),
        ]);
    }

    protected function rateLimiterName(): string
    {
        // The address ceiling; each typed address has its own tighter counter (SignInAttemptLimiter).
        return 'login_ip';
    }

    public function authenticate(): ?LoginResponse
    {
        $identifier = (string) ($this->data['email'] ?? '');
        $wait = $identifier === '' ? null : app(SignInAttemptLimiter::class)->attempt($identifier, request()->ip());

        if ($wait !== null) {
            event(new Lockout(request()->merge(['email' => $identifier])));
            Notification::make('rate-limited')->danger()->title(__('filament-panels::auth/pages/login.notifications.throttled.title', ['seconds' => $wait, 'minutes' => (int) ceil($wait / 60)]))->send();

            return null;
        }

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            $this->announceRefusedSecondFactor($exception);

            throw $exception;
        }

        if ($response instanceof LoginResponse) {
            app(SignInAttemptLimiter::class)->forgiveAddress($identifier, request()->ip());
        }

        return $response;
    }

    /**
     * A refused second-factor code (a wrong or already used recovery code above all) is also said in a notice: the error under the
     * field was not seen in a real browser once the code boxes cleared themselves, and the member could not tell a wrong code from a
     * broken screen (TD-194). One id, so a repeated refusal replaces the notice instead of stacking it.
     */
    private function announceRefusedSecondFactor(ValidationException $exception): void
    {
        if (blank($this->userUndertakingMultiFactorAuthentication)) {
            return;
        }

        $message = collect($exception->errors())->filter(static fn (array $messages, string $key): bool => str_starts_with($key, 'data.multiFactor.'))->flatten()->first();

        if (is_string($message)) {
            Notification::make('second-factor-refused')->danger()->title($message)->send();
        }
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages(['data.email' => __('auth.failed')]);
    }
}
