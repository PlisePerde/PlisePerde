<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Enums\SecurityChange;
use App\Enums\StaffRole;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Filament\Customer\Schemas\PasswordConfirmationRule;
use App\Filament\Schemas\FormLayout;
use App\Models\User;
use App\Services\Identity\CurrentSessionHash;
use App\Services\Identity\PasswordConfirmation;
use App\Services\Identity\SecurityNotices;
use App\Services\Identity\SessionRevocationCode;
use App\Services\Identity\SessionRevoker;
use App\Services\Identity\UserAgentLabel;
use App\Services\Localization\ShopClock;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * Password, active sessions and sign-out of other devices at /guvenlik/ (CP-12).
 *
 * @property-read Schema $form
 */
final class Security extends Page implements HasTable
{
    use HasLocalizedSlug;
    use InteractsWithTable;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Profile;

    #[\Override]
    protected static ?int $navigationSort = 40;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('customer.security.title');
    }

    public function getTitle(): string
    {
        return __('customer.security.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->livewireSubmitHandler('changePassword'),
            EmbeddedSchema::make('multiFactor'),
            EmbeddedTable::make(),
        ]);
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.password'), [
                TextInput::make('current_password')->label(__('customer.security.current_password'))->password()->required()->columnSpanFull(),
                TextInput::make('new_password')->label(__('customer.security.new_password'))->password()->required()->rule(Password::defaults())->same('new_password_confirmation')->different('current_password'),
                TextInput::make('new_password_confirmation')->label(__('customer.security.new_password_confirmation'))->password()->required(),
            ])->footerActions([$this->changeAction()]),
        ])->statePath('data');
    }

    /**
     * Optional app-based two-factor authentication (CP-12): the same provider and setup actions the admin panel uses.
     */
    public function multiFactor(Schema $schema): Schema
    {
        $user = Auth::user();

        return $schema->components([
            Section::make(__('customer.security.two_factor'))
                ->compact()
                ->divided()
                ->schema(collect(Filament::getMultiFactorAuthenticationProviders())
                    ->map(static fn (MultiFactorAuthenticationProvider $provider): Group => Group::make($provider->getManagementSchemaComponents())->statePath($provider->getId()))
                    ->values()
                    ->all())
                // The second step of a staff account belongs to the admin panel; it cannot be changed from here (ADR-0747).
                ->visible($user instanceof User && ! $user->hasAnyRole(StaffRole::names()) && Filament::hasMultiFactorAuthentication()),
        ]);
    }

    public function changePassword(): void
    {
        $state = $this->form->getState();
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        // The password check must not become a password guessing tool for a stolen session: the limit is per member.
        $confirmation = app(PasswordConfirmation::class);

        if ($confirmation->isBlocked($user)) {
            $this->addError('data.current_password', $confirmation->blockedMessage($user));

            return;
        }

        if (! $confirmation->check($user, (string) $state['current_password'])) {
            $this->addError('data.current_password', __('customer.security.wrong_password'));

            return;
        }

        $user->forceFill(['password' => $state['new_password']])->save();
        Auth::logoutOtherDevices((string) $state['new_password']);
        app(CurrentSessionHash::class)->refresh();
        app(SessionRevoker::class)->revokeAll($user, session()->getId());
        app(SecurityNotices::class)->send($user, SecurityChange::Password);

        $this->form->fill();
        Notification::make()->success()->title(__('customer.security.password_changed'))->send();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('customer.security.sessions'))
            ->records(fn (): array => $this->sessions())
            ->paginated(false)
            ->columns([
                TextColumn::make('device')->label(__('customer_extra.security.device'))->wrap(),
                TextColumn::make('ip')->label(__('customer_extra.security.ip')),
                TextColumn::make('last_activity')->label(__('customer_extra.security.last_activity')),
                IconColumn::make('current')->label(__('customer.security.current'))->boolean(),
            ])
            ->headerActions([$this->sendSessionCodeAction(), $this->signOutOtherDevicesAction()])
            ->emptyStateHeading(__('customer_extra.security.no_sessions'))
            ->emptyStateDescription(null);
    }

    /**
     * @return array<string, array{device: string, ip: string, last_activity: string, current: bool}>
     */
    public function sessions(): array
    {
        $current = session()->getId();

        return DB::table('sessions')->where('user_id', Auth::id())->orderByDesc('last_activity')->get()->mapWithKeys(static fn (object $row): array => [$row->id => [
            'device' => UserAgentLabel::of((string) $row->user_agent) ?? (string) __('order_ops.sessions.unknown_device'),
            'ip' => (string) $row->ip_address,
            'last_activity' => app(ShopClock::class)->longDateTime(now()->setTimestamp((int) $row->last_activity)),
            'current' => $row->id === $current,
        ]])->all();
    }

    /**
     * The button submits the form (so Enter does too); the closure serves a call by the action's name.
     */
    public function changeAction(): Action
    {
        return Action::make('change')->label(__('customer.security.change'))->submit('changePassword')->action(fn () => $this->changePassword());
    }

    public function sendSessionCodeAction(): Action
    {
        return Action::make('sendSessionCode')
            ->label(__('customer_identity.security.send_code'))
            ->color('gray')
            ->action(function (): void {
                $user = Auth::user();
                abort_unless($user instanceof User, 403);

                try {
                    app(SessionRevocationCode::class)->send($user);
                } catch (OtpThrottledException|OtpDeliveryException) {
                    Notification::make()->danger()->title(__('customer_identity.security.code_failed'))->send();

                    return;
                }

                Notification::make()->success()->title(__('customer_identity.security.code_sent'))->send();
            });
    }

    /**
     * MUS-67: close every other session, confirmed by the current password or, for a member without one, an e-mail code.
     */
    public function signOutOtherDevicesAction(): Action
    {
        return Action::make('signOutOtherDevices')
            ->label(__('customer_identity.security.other_devices'))
            ->color('danger')
            ->modalHeading(__('customer_identity.security.other_devices'))
            ->modalDescription(__('customer_identity.security.other_devices_help'))
            ->schema([
                TextInput::make('password')->label(__('customer.security.current_password'))->password()->requiredWithout('code')
                    ->rule(static fn (Get $get): Closure => filled($get('password')) ? PasswordConfirmationRule::make() : static function (): void {}),
                TextInput::make('code')->label(__('customer_identity.security.code'))->requiredWithout('password')->maxLength(12)->autocomplete('one-time-code')
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        $user = Auth::user();

                        if (! is_string($value) || $value === '') {
                            return;
                        }

                        if (! $user instanceof User || app(PasswordConfirmation::class)->isBlocked($user)) {
                            $fail((string) __('customer_identity.password_confirm_blocked'));

                            return;
                        }

                        if (! app(SessionRevocationCode::class)->verify($user, $value)) {
                            app(PasswordConfirmation::class)->recordFailure($user);
                            $fail((string) __('customer_identity.security.code_invalid'));
                        }
                    }),
            ])
            ->action(function (array $data): void {
                $user = Auth::user();
                abort_unless($user instanceof User, 403);

                if (filled($data['password'] ?? null)) {
                    // Re-hashes the stored password, so every other browser's session fails the password check at once.
                    Auth::logoutOtherDevices((string) $data['password']);
                    app(CurrentSessionHash::class)->refresh();
                }

                app(SessionRevoker::class)->revokeAll($user, session()->getId());
                Notification::make()->success()->title(__('customer_identity.security.other_devices_done'))->send();
            });
    }

    protected static function addressKey(): string
    {
        return 'security';
    }
}
