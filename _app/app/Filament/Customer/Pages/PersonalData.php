<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\CustomerNavigationGroup;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Exceptions\Privacy\AccountDeletionException;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Filament\Customer\Schemas\PasswordConfirmationRule;
use App\Jobs\ExportPersonalData;
use App\Models\User;
use App\Services\Identity\AuthGuards;
use App\Services\Identity\PanelSignOut;
use App\Services\Identity\PasswordConfirmation;
use App\Services\Privacy\AccountAnonymizer;
use App\Services\Privacy\DeletionCode;
use App\Services\Privacy\ExportLifetime;
use App\Services\Privacy\PendingErasures;
use App\Services\Privacy\PersonalDataDownloadUrl;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * /kisisel-verilerim/ (MUS-82): download my data, delete my account. Deletion asks for the password (or, for an account without
 * one, an e-mail code) and a clear confirmation (MUS-86) and is anonymization (MUS-84); it waits while an order, return or service request is open (MUS-87).
 */
final class PersonalData extends Page implements HasTable
{
    use HasLocalizedSlug;
    use InteractsWithTable;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Profile;

    #[\Override]
    protected static ?int $navigationSort = 30;

    private const string EXPORT_POLL = '5s';

    /** How many export files the member had when they asked for another; null until they ask. */
    public ?int $exportsBeforeRequest = null;

    public static function getNavigationLabel(): string
    {
        return __('customer.privacy.title');
    }

    public function getTitle(): string
    {
        return __('customer.privacy.title');
    }

    /**
     * The member's export files, newest first: name, formats and expiry.
     *
     * @return list<array{name: string, expires: string}>
     */
    public function exports(): array
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return [];
        }

        $disk = Storage::disk(config()->string('privacy.export_disk'));
        $names = [];

        foreach ($disk->files(config()->string('privacy.export_directory').'/'.$user->public_id) as $file) {
            $names[pathinfo($file, PATHINFO_FILENAME)] = $disk->lastModified($file);
        }

        arsort($names);

        return array_map(static fn (string $name, int $time): array => ['name' => $name, 'expires' => CarbonImmutable::createFromTimestamp($time + app(ExportLifetime::class)->hours() * 3600, app(GeneralSettings::class)->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('L LT')], array_keys($names), $names);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('customer.privacy.exports'))
            ->records(fn (): array => collect($this->exports())->keyBy('name')->all())
            ->paginated(false)
            // After a request the list checks back until the new file shows, so the member need not reload the page (T2-MP-004).
            ->poll(fn (): ?string => $this->exportsBeforeRequest !== null && count($this->exports()) <= $this->exportsBeforeRequest ? self::EXPORT_POLL : null)
            ->columns([
                TextColumn::make('name')->label(__('customer_extra.privacy.file')),
                TextColumn::make('expires')->label(__('customer_extra.privacy.expires'))
                    ->formatStateUsing(static fn (string $state): string => __('customer.privacy.expires', ['date' => $state])),
            ])
            ->recordActions([
                Action::make('json')->label('JSON')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(static fn (array $record): string => PersonalDataDownloadUrl::url(app()->getLocale(), $record['name'], 'json')),
                Action::make('pdf')->label('PDF')->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(static fn (array $record): string => PersonalDataDownloadUrl::url(app()->getLocale(), $record['name'], 'pdf')),
            ])
            ->emptyStateHeading(__('customer.privacy.no_exports'))
            ->emptyStateDescription(null)
            ->emptyStateIcon(Heroicon::OutlinedArrowDownTray);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('customer.privacy.your_data'))
                ->schema([Text::make(__('customer.privacy.intro'))])
                ->footerActions([$this->requestExportAction(), $this->otherRequestsAction()]),
            EmbeddedTable::make(),
            Section::make(__('customer.privacy.delete'))
                ->schema([Text::make(__('customer.privacy.delete_help'))])
                ->footerActions([$this->sendDeletionCodeAction(), $this->deleteAccountAction()])
                // A staff account is closed in the admin panel: deleting it here would take its roles with it (ADR-0747).
                ->visible(! self::isStaffAccount()),
        ]);
    }

    public function requestExportAction(): Action
    {
        return Action::make('requestExport')
            ->label(__('customer.privacy.request_export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->modalDescription(__('customer.privacy.export_help'))
            ->modalSubmitActionLabel(__('customer.privacy.request_export'))
            // The file holds the whole account, so an open session alone is not enough: the password counts wrong answers per member (C-011).
            ->schema([TextInput::make('password')->label(__('customer.privacy.password'))->password()->required()->rule(static fn (): Closure => PasswordConfirmationRule::make())])
            ->action(function (): void {
                $user = Auth::user();
                abort_unless($user instanceof User && $user->status !== UserStatus::Anonymized->value, 403);

                // The file holds everything the address is tied to, so the owner proves the address first (MUS-14, Q-106).
                if (! $user->hasVerifiedEmail()) {
                    Notification::make()->title(__('customer.privacy.export_unverified'))->warning()
                        ->actions([Action::make('verifyEmail')->label(__('customer.privacy.verify_email'))->url(Filament::getEmailVerificationPromptUrl())])
                        ->send();

                    return;
                }

                if (count($this->exports()) >= config()->integer('privacy.max_exports_per_user')) {
                    Notification::make()->title(__('customer.privacy.export_limit'))->warning()->send();

                    return;
                }

                $this->exportsBeforeRequest = count($this->exports());
                ExportPersonalData::dispatch($user->id);
                Notification::make()->title(__('customer.privacy.export_requested'))->success()->send();
            });
    }

    public function otherRequestsAction(): Action
    {
        // Correction, objection and the other rights of the notice go through the public request form (LEG-03-0033).
        return Action::make('otherRequests')
            ->label(__('privacy_request.form.title'))
            ->icon(Heroicon::OutlinedClipboardDocumentList)
            ->color('gray')
            ->url(static fn (): string => app(StorePages::class)->url('privacy.request'));
    }

    public function sendDeletionCodeAction(): Action
    {
        return Action::make('sendDeletionCode')
            ->label(__('customer.privacy.send_code'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('customer.privacy.code_help'))
            ->action(function (): void {
                $user = Auth::user();
                abort_unless($user instanceof User && $user->status !== UserStatus::Anonymized->value, 403);

                try {
                    app(DeletionCode::class)->send($user);
                } catch (OtpThrottledException) {
                    Notification::make()->title(__('customer.privacy.code_throttled'))->warning()->send();

                    return;
                } catch (OtpDeliveryException) {
                    Notification::make()->title(__('customer.privacy.code_failed'))->danger()->send();

                    return;
                }

                Notification::make()->title(__('customer.privacy.code_sent'))->success()->send();
            });
    }

    public function deleteAccountAction(): Action
    {
        return Action::make('deleteAccount')
            // A staff account is closed in the admin panel: deleting it here would take its roles with it (ADR-0747).
            ->visible(static fn (): bool => ! self::isStaffAccount())
            ->label(__('customer.privacy.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->modalHeading(__('customer.privacy.delete_heading'))
            ->modalDescription(__('customer.privacy.delete_help'))
            ->schema([
                // Both proofs count wrong answers per member, so the deletion dialog cannot be used to guess a password or a code.
                // Only the password field asks for "password or code": the same sentence under both fields read as two errors (T6b-musteri-003).
                TextInput::make('password')->label(__('customer.privacy.password'))->password()->requiredWithout('code')->validationMessages(['required_without' => (string) __('customer.privacy.proof_required')])
                    ->rule(static fn (Get $get): Closure => filled($get('password')) ? PasswordConfirmationRule::make() : static function (): void {}),
                TextInput::make('code')->label(__('customer.privacy.code'))->helperText(__('customer.privacy.code_field_help'))->maxLength(12)->autocomplete('one-time-code')
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        $user = Auth::user();

                        if (! is_string($value) || $value === '') {
                            return;
                        }

                        $confirmation = app(PasswordConfirmation::class);

                        if (! $user instanceof User || $confirmation->isBlocked($user)) {
                            $fail((string) __('customer_identity.password_confirm_blocked'));

                            return;
                        }

                        if (! app(DeletionCode::class)->verify($user, $value)) {
                            $confirmation->recordFailure($user);
                            $fail((string) __('customer.privacy.code_invalid'));
                        }
                    }),
                Checkbox::make('confirm')->label(__('customer.privacy.confirm'))->accepted()->required()->validationMessages(['accepted' => (string) __('customer.privacy.confirm_required'), 'required' => (string) __('customer.privacy.confirm_required')]),
            ])
            ->action(function (): mixed {
                $user = Auth::user();
                abort_unless($user instanceof User, 403);

                try {
                    app(AccountAnonymizer::class)->anonymize($user);
                } catch (AccountDeletionException $exception) {
                    if ($exception->reason === 'open_work') {
                        app(PendingErasures::class)->defer($user);
                    }

                    Notification::make()->title(__('customer.privacy.errors.'.$exception->reason))->warning()->send();

                    return null;
                }

                app(PanelSignOut::class)->handle(AuthGuards::MEMBER);

                return redirect('/');
            });
    }

    private static function isStaffAccount(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole(StaffRole::names());
    }

    protected static function addressKey(): string
    {
        return 'personal_data';
    }
}
