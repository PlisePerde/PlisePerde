<?php

declare(strict_types=1);

namespace App\Filament\Customer\Auth;

use App\Exceptions\Identity\OtpThrottledException;
use App\Filament\Auth\Concerns\UsesConfiguredRateLimit;
use App\Filament\Customer\Concerns\RemembersShopHome;
use App\Models\User;
use App\Services\Identity\EmailVerification;
use App\Services\Security\RateLimits;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Pages\EmailVerification\EmailVerificationPrompt;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Validation\ValidationException;

/**
 * /eposta-dogrula/ (MUS-13): the signed-in member types the six-digit code from the message, or asks for a new one. The
 * link in the same message is handled by the panel's own verification route. A wrong or used code says only that the code is
 * invalid; the send and attempt limits of `security.otp_*` apply.
 *
 * @property-read Schema $form
 */
final class CustomerEmailVerification extends EmailVerificationPrompt
{
    use RemembersShopHome;
    use UsesConfiguredRateLimit;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->returnToTheShopInThisLanguage((bool) $this->getVerifiable()->hasVerifiedEmail());
        parent::mount();

        $this->form->fill();
    }

    protected function sendEmailVerificationNotification(MustVerifyEmail $user): void
    {
        if (! $user instanceof User) {
            return;
        }

        try {
            app(EmailVerification::class)->send($user);
        } catch (OtpThrottledException) {
            Notification::make()->danger()->title(__('customer.verify.too_many'))->send();
        }
    }

    protected function rateLimiterName(): string
    {
        return 'email_verification';
    }

    public function verify(): void
    {
        $limit = app(RateLimits::class)->values('email_verification');

        try {
            $this->rateLimit($limit['max'], $limit['decay_seconds']);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return;
        }

        $user = Filament::auth()->user();
        $code = (string) ($this->form->getState()['code'] ?? '');

        if (! $user instanceof User || ! app(EmailVerification::class)->verify($user, $code)) {
            throw ValidationException::withMessages(['data.code' => __('customer.verify.invalid')]);
        }

        $this->returnToTheShopInThisLanguage(true);
        redirect()->intended(Filament::getUrl());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('customer.login.code'))->required()->inputMode('numeric')->regex('/^\d{6}$/')->length(6)->autocomplete('one-time-code')->autofocus(),
        ])->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('customer.verify.sent', ['email' => $this->getVerifiable()->getEmailForVerification()])),
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('verify')->footer([
                Actions::make([
                    Action::make('verify')->label(__('customer.verify.submit'))->submit('verify'),
                    $this->resendNotificationAction(),
                ])->key('form-actions'),
            ]),
        ]);
    }
}
