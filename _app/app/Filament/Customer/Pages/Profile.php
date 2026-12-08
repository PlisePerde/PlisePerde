<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Exceptions\Identity\ContactUnavailableException;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Filament\Customer\Schemas\PasswordConfirmationRule;
use App\Filament\Customer\Schemas\PhoneFields;
use App\Filament\Schemas\FormLayout;
use App\Models\Locale;
use App\Models\User;
use App\Services\Identity\ContactChange;
use App\Services\Identity\EmailKey;
use App\Services\Identity\PhoneCountries;
use App\Services\Identity\PhoneDisplay;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Identity\PhoneVerification;
use App\Services\Localization\Locales;
use App\Services\Messaging\ConsentLedger;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\ConsentTexts;
use App\Services\Messaging\OtpDelivery;
use App\Settings\MessagingSettings;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Name, e-mail, phone, language and permissions at /profil/ (CP-03, MUS-71). The phone is stored as E.164. A new e-mail address, or a
 * new number replacing a proved one, waits until its code is typed (MUS-41, MUS-72).
 *
 * @property-read Schema $form
 */
final class Profile extends Page
{
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Profile;

    #[\Override]
    protected static ?int $navigationSort = 10;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('customer.profile.title');
    }

    public function getTitle(): string
    {
        return __('customer.profile.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->livewireSubmitHandler('save')
                ->footer([Actions::make([$this->saveAction()])]),
        ]);
    }

    public function mount(): void
    {
        $this->fillFromAccount();
    }

    public function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.account'), [
                TextInput::make('first_name')->label(__('customer.profile.first_name'))->required()->maxLength(100),
                TextInput::make('last_name')->label(__('customer.profile.last_name'))->required()->maxLength(100),
                TextInput::make('email')->label(__('customer.profile.email'))->email()->required()->maxLength(254)->live(onBlur: true)
                    ->helperText(fn (): ?string => $this->pendingNote('pending_email')),
                Select::make('preferred_locale')->label(__('customer_identity.profile.language'))->helperText(__('customer_identity.profile.language_help'))
                    ->options(static fn (): array => app(Locales::class)->active()->mapWithKeys(static fn (Locale $locale): array => [$locale->code => $locale->name])->all())
                    ->required()->selectablePlaceholder(false),
                TextInput::make('current_password')->label(__('customer.profile.current_password'))->helperText(__('customer.profile.current_password_help'))->password()->revealable()->autocomplete('current-password')
                    ->visible(fn (Get $get): bool => $this->emailWouldChange((string) $get('email')))->required(fn (Get $get): bool => $this->emailWouldChange((string) $get('email')))
                    ->rule(fn (): Closure => PasswordConfirmationRule::make())->dehydrated(false)->columnSpanFull(),
            ])->footerActions([$this->sendEmailCodeAction(), $this->confirmEmailAction(), $this->cancelPendingAction()]),
            FormLayout::card(__('form_layout.cards.phone'), [
                PhoneFields::country(),
                PhoneFields::number(__('customer.profile.phone'))->helperText(fn (Get $get): ?string => $this->pendingNote('pending_phone') ?? $this->sharedPhoneNote($get)),
            ])->footerActions([$this->sendPhoneCodeAction(), $this->confirmPhoneAction()]),
            FormLayout::card(__('customer.profile.consent_title'), [
                Toggle::make('consent_email')->label(__('customer.profile.consent_email'))->helperText(static fn (): ?string => app(ConsentTexts::class)->body(app()->getLocale())),
                Toggle::make('consent_sms')->label(__('customer.profile.consent_sms'))->visible(static fn (Get $get): bool => self::usablePhone($get))
                    ->disabled(fn (): bool => ! $this->phoneIsProved())->helperText(fn (): ?string => $this->phoneIsProved() ? null : (string) __('customer.profile.consent_needs_proof')),
                Toggle::make('consent_whatsapp')->label(__('customer_identity.profile.consent_whatsapp'))->visible(static fn (Get $get): bool => app(MessagingSettings::class)->whatsapp_enabled && self::usablePhone($get))
                    ->disabled(fn (): bool => ! $this->phoneIsProved())->helperText(fn (): ?string => $this->phoneIsProved() ? null : (string) __('customer.profile.consent_needs_proof')),
            ])->columns(1)->description(__('customer.profile.consent_help'))->visible(static fn (): bool => app(ConsentTexts::class)->current(app()->getLocale()) !== null),
        ])->statePath('data');
    }

    private static function usablePhone(Get $get): bool
    {
        $phone = $get('phone');

        return is_string($phone) && PhoneFields::normalize($phone, $get(PhoneFields::COUNTRY)) !== null;
    }

    private function fillFromAccount(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $consent = app(ConsentPreferences::class)->stateFor($user);

        $this->form->fill([
            'first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email,
            'preferred_locale' => $user->preferred_locale ?? app()->getLocale(),
            // The stored number is shown as national digits (5550000001); the picked country reads it back.
            'phone' => $user->phone === null ? null : app(PhoneDisplay::class)->forField($user->phone), 'phone_country' => app(PhoneCountries::class)->of($user->phone),
            'consent_email' => $consent['email'], 'consent_sms' => $consent['sms'], 'consent_whatsapp' => $consent['whatsapp'],
        ]);
    }

    private function emailWouldChange(string $typed): bool
    {
        $user = Auth::user();

        return $user instanceof User && trim($typed) !== '' && EmailKey::of($typed) !== EmailKey::of((string) $user->email);
    }

    /**
     * A number another account also uses is allowed; the member is only told it is in use elsewhere, never whose it is.
     */
    private function sharedPhoneNote(Get $get): ?string
    {
        $user = Auth::user();
        $typed = $get('phone');
        $e164 = is_string($typed) ? PhoneFields::normalize($typed, $get(PhoneFields::COUNTRY)) : null;

        if (! $user instanceof User || $e164 === null || $e164 === $user->phone) {
            return null;
        }

        return User::query()->where('phone', $e164)->whereKeyNot($user->id)->exists() ? (string) __('customer.profile.phone_shared_note') : null;
    }

    private function pendingNote(string $column): ?string
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->getAttribute($column) === null) {
            return null;
        }

        return $column === 'pending_email'
            ? (string) __('customer_identity.profile.pending_email', ['email' => (string) $user->pending_email])
            : (string) __('customer_identity.profile.pending_phone', ['phone' => app(PhoneDisplay::class)->format($user->pending_phone)]);
    }

    public function save(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $state = $this->form->getState();
        $typed = trim((string) ($state['phone'] ?? ''));
        $phone = $typed === '' ? null : PhoneFields::normalize($typed, $state[PhoneFields::COUNTRY] ?? null);
        $emailChanged = $this->emailWouldChange((string) $state['email']);

        if (! $this->acceptsPhone($user, $typed, $phone) || ($emailChanged && ! $this->acceptsEmail($user, (string) $state['email']))) {
            return;
        }

        $previousEmail = (string) $user->email;
        $previousPhone = $user->phone;

        $user->fill([
            'first_name' => $state['first_name'],
            'last_name' => $state['last_name'],
            'name' => trim($state['first_name'].' '.$state['last_name']),
            'preferred_locale' => $state['preferred_locale'],
        ])->save();

        $notes = [];
        $change = app(ContactChange::class);

        if ($phone === null && $user->phone !== null) {
            $change->removePhone($user);
        } elseif ($phone !== null && $phone !== $user->phone && $change->requestPhone($user, $phone)) {
            $notes[] = $this->sendPendingPhoneCode($user);
        }

        if ($emailChanged) {
            $notes[] = $this->requestEmail($user, (string) $state['email']);
        }

        // The form offered the choice only while a consent text is published; saving it is the member's answer, "no" included.
        if (app(ConsentTexts::class)->current(app()->getLocale()) !== null) {
            $user->forceFill(['marketing_choice_at' => now()])->save();

            // A new address or number is a new recipient: the old permission is never carried over, it has to be given again.
            $samePhone = $user->phone === $previousPhone;
            $wanted = [];

            // A number that was never proved is neither granted nor refused; its boxes stay shut until the member proves it.
            if (! $samePhone || $this->phoneIsProved()) {
                $wanted = [
                    'sms' => $samePhone && (bool) ($state['consent_sms'] ?? false),
                    'whatsapp' => $samePhone && (bool) ($state['consent_whatsapp'] ?? false),
                ];
            }

            if ($emailChanged) {
                // Leaving an address behind ends its permission without blocking it: it is no refusal of whoever holds it next.
                app(ConsentPreferences::class)->apply($user, app()->getLocale(), $previousEmail, null, ['email' => false], ConsentLedger::ADDRESS_RELEASED, request()->ip());
            } else {
                $wanted['email'] = (bool) ($state['consent_email'] ?? false);
            }

            app(ConsentPreferences::class)->apply($user, app()->getLocale(), $previousEmail, $user->phone, $wanted, 'preference_center', request()->ip());
        }

        $this->fillFromAccount();
        Notification::make()->success()->title(__('customer.profile.saved'))->body(implode(' ', array_filter($notes)) ?: null)->send();
    }

    /**
     * A number that replaces a proved one must be able to receive the code that proves it (MUS-38, MUS-41), ; a number another account
     * also uses is allowed (see sharedPhoneNote).
     */
    private function acceptsPhone(User $user, string $typed, ?string $phone): bool
    {
        if ($typed === '' || $phone === $user->phone) {
            return true;
        }

        $error = match (true) {
            $phone === null => 'customer.profile.phone_invalid',
            $user->phone_verified_at !== null && ! app(PhoneNormalizer::class)->canReceiveSms($phone) => 'customer_identity.phone_not_mobile',
            default => null,
        };

        if ($error === null) {
            return true;
        }

        $this->addError('data.phone', (string) __($error));

        return false;
    }

    private function acceptsEmail(User $user, string $email): bool
    {
        if (! User::query()->where('email_key', EmailKey::of($email))->whereKeyNot($user->id)->exists()) {
            return true;
        }

        $this->addError('data.email', (string) __('customer.profile.email_unavailable'));

        return false;
    }

    private function requestEmail(User $user, string $email): string
    {
        try {
            app(ContactChange::class)->requestEmail($user, $email);
        } catch (OtpThrottledException|OtpDeliveryException) {
            return (string) __('customer.profile.phone_code_failed');
        }

        return (string) __('customer_identity.profile.email_code_sent');
    }

    private function sendPendingPhoneCode(User $user): string
    {
        try {
            app(ContactChange::class)->sendPhoneCode($user);
        } catch (OtpThrottledException|OtpDeliveryException) {
            return (string) __('customer_identity.profile.phone_waiting');
        }

        return (string) __('customer.profile.phone_code_sent');
    }

    public function cancelPendingAction(): Action
    {
        return Action::make('cancelPending')
            ->label(__('customer_identity.profile.cancel_pending'))
            ->color('gray')
            ->visible(fn (): bool => $this->member()?->pending_email !== null || $this->member()?->pending_phone !== null)
            ->action(function (): void {
                $user = $this->member();
                abort_unless($user instanceof User, 403);
                app(ContactChange::class)->cancelPending($user);
                Notification::make()->success()->title(__('customer_identity.profile.pending_cancelled'))->send();
            });
    }

    /**
     * The button submits the form (so Enter does too); the closure serves a call by the action's name.
     */
    public function saveAction(): Action
    {
        return Action::make('save')->label(__('customer.profile.save'))->submit('save')->action(fn () => $this->save());
    }

    public function sendEmailCodeAction(): Action
    {
        return Action::make('sendEmailCode')
            ->label(__('customer_identity.profile.send_email_code'))
            ->color('gray')
            ->visible(fn (): bool => $this->member()?->pending_email !== null)
            ->action(function (): void {
                $user = $this->member();
                abort_unless($user instanceof User, 403);

                try {
                    app(ContactChange::class)->sendEmailCode($user);
                } catch (OtpThrottledException|OtpDeliveryException) {
                    Notification::make()->danger()->title(__('customer.profile.phone_code_failed'))->send();

                    return;
                }

                Notification::make()->success()->title(__('customer_identity.profile.email_code_sent'))->send();
            });
    }

    public function confirmEmailAction(): Action
    {
        return Action::make('confirmEmail')
            ->label(__('customer_identity.profile.confirm_email'))
            ->color('gray')
            ->visible(fn (): bool => $this->member()?->pending_email !== null)
            ->schema([TextInput::make('code')->label(__('customer.profile.phone_code_label'))->required()->maxLength(12)->autocomplete('one-time-code')])
            ->action(function (array $data): void {
                $user = $this->member();
                abort_unless($user instanceof User, 403);

                try {
                    $confirmed = app(ContactChange::class)->confirmEmail($user, (string) $data['code']);
                } catch (ContactUnavailableException) {
                    Notification::make()->danger()->title(__('customer.profile.email_unavailable'))->send();

                    return;
                }

                if (! $confirmed) {
                    Notification::make()->danger()->title(__('customer.profile.phone_code_wrong'))->send();

                    return;
                }

                $this->fillFromAccount();
                Notification::make()->success()->title(__('customer_identity.profile.email_changed'))->send();
            });
    }

    public function sendPhoneCodeAction(): Action
    {
        return Action::make('sendPhoneCode')
            ->label(__('customer.profile.phone_code_send'))
            ->color('gray')
            ->visible(fn (): bool => $this->phoneNeedsProof())
            ->action(function (): void {
                $user = $this->member();
                abort_unless($user instanceof User, 403);

                try {
                    $user->pending_phone !== null ? app(ContactChange::class)->sendPhoneCode($user) : app(PhoneVerification::class)->send($user);
                } catch (OtpThrottledException|OtpDeliveryException) {
                    Notification::make()->danger()->title(__('customer.profile.phone_code_failed'))->send();

                    return;
                }

                Notification::make()->success()->title(__('customer.profile.phone_code_sent'))->send();
            });
    }

    public function confirmPhoneAction(): Action
    {
        return Action::make('confirmPhone')
            ->label(__('customer.profile.phone_code_confirm'))
            ->color('gray')
            ->visible(fn (): bool => $this->phoneNeedsProof())
            ->schema([TextInput::make('code')->label(__('customer.profile.phone_code_label'))->required()->maxLength(12)])
            ->action(function (array $data): void {
                $user = $this->member();
                abort_unless($user instanceof User, 403);

                try {
                    $confirmed = $user->pending_phone !== null
                        ? app(ContactChange::class)->confirmPhone($user, (string) $data['code'])
                        : app(PhoneVerification::class)->verify($user, (string) $data['code']);
                } catch (ContactUnavailableException) {
                    $confirmed = false;
                }

                if (! $confirmed) {
                    Notification::make()->danger()->title(__('customer.profile.phone_code_wrong'))->send();

                    return;
                }

                $this->fillFromAccount();
                Notification::make()->success()->title(__('customer.profile.phone_verified'))->send();
            });
    }

    /**
     * A waiting new number, or a stored one that was never proved, that can receive a code.
     */
    private function phoneNeedsProof(): bool
    {
        $user = $this->member();

        if (! $user instanceof User) {
            return false;
        }

        $number = $user->pending_phone ?? ($user->phone_verified_at === null ? $user->phone : null);

        // A code that cannot be sent is not offered (spec 071).
        return $number !== null && app(OtpDelivery::class)->smsIsOpen() && app(PhoneNormalizer::class)->canReceiveSms($number);
    }

    /**
     * SMS and WhatsApp permission is taken for a number the member has proved to hold, never for one that only sits in the profile.
     */
    private function phoneIsProved(): bool
    {
        $user = $this->member();

        return $user instanceof User && $user->phone !== null && $user->phone_verified_at !== null;
    }

    private function member(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected static function addressKey(): string
    {
        return 'profile';
    }
}
