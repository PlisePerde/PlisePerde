<?php

declare(strict_types=1);

namespace App\Filament\Customer\Auth;

use App\Enums\QueueName;
use App\Filament\Customer\Concerns\RemembersShopHome;
use App\Livewire\Concerns\StampsForm;
use App\Mail\AccountExistsMail;
use App\Models\User;
use App\Services\Customers\CustomerCountries;
use App\Services\Customers\CustomerRegistration;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneDefaultCountry;
use App\Services\Legal\LegalPages;
use App\Services\Legal\MembershipAcceptances;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\SiteUrl;
use App\Services\Security\RateLimits;
use App\Services\Security\TurnstileVerifier;
use App\Settings\SecuritySettings;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Auth\Events\Registered;
use Filament\Auth\Http\Responses\Contracts\RegistrationResponse;
use Filament\Auth\Pages\Register;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;
use SensitiveParameter;

/**
 * Member registration at /kayit-ol/ (MUS-06..MUS-16, CP-17, CK-001..CK-003): full name, e-mail address and password only. By the
 * owner's decision (Q-124, ADR-0715) an address that already has an account is told so plainly on screen, with the sign-in and
 * password reset buttons; the address owner also gets the "you already have an account" e-mail. The enumeration risk this opens is
 * bounded by the register rate limits (per IP and per typed address), the bot check and the honeypot. A new address gets an
 * account (and a verification message only while `security.email_verification_required` is on). Nobody is signed in by registering.
 */
final class CustomerRegister extends Register
{
    use RemembersShopHome;
    use StampsForm;

    public string $turnstileToken = '';

    /**
     * A member who is already signed in is sent back to the shop in the language of the page they asked for, not to the main language.
     */
    #[\Override]
    public function mount(): void
    {
        $this->returnToTheShopInThisLanguage(Filament::auth()->check());
        parent::mount();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('customer.register.name'))->required()->maxLength(200)->autocomplete('name')->autofocus(),
            TextInput::make('email')->label(__('filament-panels::auth/pages/register.form.email.label'))->email()->required()->maxLength(254)->autocomplete('email'),
            $this->passwordField(),
            $this->termsField(),
            // MUS-07, MUS-08, KVG-03: the data protection notice is only linked where the data is collected, never ticked.
            ...$this->privacyNotice(),
            $this->honeypotField(),
            View::make('filament.customer.turnstile'),
        ]);
    }

    /**
     * The trap field a person never sees or fills (hidden, out of the tab order, no autofill); a bot that fills every input does.
     */
    private function honeypotField(): TextInput
    {
        return TextInput::make('website')->hiddenLabel()->default('')->maxLength(255)->dehydrated()
            ->extraFieldWrapperAttributes(['hidden' => true, 'aria-hidden' => 'true'])
            ->extraInputAttributes(['tabindex' => '-1', 'autocomplete' => 'off']);
    }

    /**
     * The KVKK notice is linked where the account data is collected, never ticked (KVG-03, KVG-04).
     *
     * @return list<Text>
     */
    private function privacyNotice(): array
    {
        $link = app(LegalPages::class)->link('kvkk_notice', app()->getLocale());

        return $link === null ? [] : [Text::make(new HtmlString(e((string) __('checkout_legal.privacy_notice')).' <a href="'.e($link['url']).'" target="_blank" rel="noopener" class="underline">'.e($link['label']).'</a>'))];
    }

    /**
     * The unticked membership agreement box, offered only while a published text exists in the visitor's language (YSL-17).
     */
    private function termsField(): Checkbox
    {
        $label = app(MembershipAcceptances::class)->consentLabel(app()->getLocale());

        return Checkbox::make('accept_terms')->label($label)->default(false)->accepted()->validationMessages(['accepted' => (string) __('membership_terms.must_accept')])->visible($label !== null);
    }

    /**
     * CK-003: one password box without a repeat field; the member can reveal what was typed.
     */
    private function passwordField(): TextInput
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/register.form.password.label'))
            ->password()->revealable()->required()->autocomplete('new-password')
            ->rule(Password::defaults())->showAllValidationMessages()
            ->dehydrateStateUsing(static fn (#[SensitiveParameter] string $state): string => Hash::make($state))
            ->validationAttribute(__('filament-panels::auth/pages/register.form.password.validation_attribute'));
    }

    #[Exposed]
    public function register(): ?RegistrationResponse
    {
        $limit = app(RateLimits::class)->values('register');

        try {
            $this->rateLimit($limit['max'], $limit['decay_seconds']);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $trapped = filled($data['website'] ?? null);
        unset($data['website']);

        if (! $trapped && $this->submittedTooFast()) {
            Notification::make()->warning()->title(__('bot_check.too_fast'))->send();

            return null;
        }

        if (! $trapped && ! $this->passesHumanCheck()) {
            return null;
        }

        // A bot that fills the hidden field gets the normal answer and nothing is created.
        $alreadyMember = false;

        if (! $trapped && ! $this->isRegisterRateLimited((string) $data['email'])) {
            $alreadyMember = $this->createOrWarn($data);
        } elseif (! $trapped) {
            return null;
        }

        $notification = Notification::make()->actions($this->nextStepActions())->persistent();
        $alreadyMember ? $notification->warning()->title((string) __('customer.register.already_member')) : $notification->success()->title($this->answer());
        $notification->send();
        $this->form->fill();

        return null;
    }

    /**
     * Creates the account, or warns the owner of an address that already has one.
     *
     * @param  array<string, mixed>  $data
     * @return bool true when the address already had an account
     */
    private function createOrWarn(array $data): bool
    {
        $email = (string) $data['email'];
        $existing = User::query()->where('email_key', EmailKey::of($email))->first();

        if ($existing instanceof User) {
            $paths = app(CustomerPanelPaths::class);
            $language = $paths->memberLocale($existing->preferred_locale ?? app()->getLocale());
            Mail::to($existing->email)->queue(new AccountExistsMail($existing->preferred_locale ?? app()->getLocale(), SiteUrl::to($paths->signIn($language)), SiteUrl::to($paths->passwordRequest($language)))->onQueue(QueueName::Notifications->value));

            return true;
        }

        $user = app(CustomerRegistration::class)->register($data, $email, $this->defaultCountry(), app()->getLocale(), request()->ip(), request()->userAgent());

        event(new Registered($user));

        // CK-001: the confirmation message goes out only while the setting asks for it, in the background so the answer takes the same time either way.
        if (app(SecuritySettings::class)->email_verification_required) {
            $user->sendEmailVerificationNotification();
        }

        return false;
    }

    /**
     * The answer for a new address (an already registered one gets `customer.register.already_member`, Q-124).
     */
    private function answer(): string
    {
        return (string) __(app(SecuritySettings::class)->email_verification_required ? 'customer.register.check_mail' : 'customer.register.received');
    }

    /**
     * CK-002: the two links every answer carries, so a returning member needs no second search.
     *
     * @return list<Action>
     */
    private function nextStepActions(): array
    {
        $paths = app(CustomerPanelPaths::class);

        return [
            Action::make('signIn')->label(__('customer.register.sign_in'))->url(SiteUrl::to($paths->signIn()))->button(),
            Action::make('forgotPassword')->label(__('customer.register.forgot_password'))->url(SiteUrl::to($paths->passwordRequest()))->color('gray')->button(),
        ];
    }

    /**
     * The country of the shop the visitor is on, when members of it may be recorded.
     */
    private function defaultCountry(): ?string
    {
        $code = app(PhoneDefaultCountry::class)->code();

        return array_key_exists($code, app(CustomerCountries::class)->options()) ? $code : null;
    }

    /**
     * Filament's second counter (per typed address, two tries a minute) also reads the `register` setting (SEC-17).
     */
    protected function isRegisterRateLimited(string $email): bool
    {
        $limit = app(RateLimits::class)->values('register');
        $key = 'register-email:'.hash('sha256', EmailKey::of($email));

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            $this->getRateLimitedNotification(new TooManyRequestsException(self::class, 'register', (string) request()->ip(), RateLimiter::availableIn($key)))?->send();

            return true;
        }

        RateLimiter::hit($key, $limit['decay_seconds']);

        return false;
    }

    private function passesHumanCheck(): bool
    {
        $verifier = app(TurnstileVerifier::class);

        if (! $verifier->enabled()) {
            return true;
        }

        $passed = $verifier->passes($this->turnstileToken, request()->ip());
        $this->turnstileToken = '';
        $this->dispatch('turnstile-reset');

        if (! $passed) {
            Notification::make()->danger()->title(__('bot_check.failed'))->send();
        }

        return $passed;
    }
}
