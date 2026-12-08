<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Contracts\EInvoiceProvider;
use App\Exceptions\Invoicing\IntegratorBusyException;
use App\Exceptions\Invoicing\InvoiceException;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\EInvoiceHealth;
use App\Services\Invoicing\EInvoiceSettingsWriter;
use App\Services\Invoicing\InvoiceProviders;
use App\Services\Invoicing\Parasut\ParasutAccount;
use App\Services\Invoicing\Parasut\ParasutAuthorization;
use App\Services\Invoicing\ParasutCredentialNames;
use App\Services\Settings\SettingsVersion;
use App\Settings\IntegrationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Chooses the e-invoice integrator, keeps its credentials encrypted, connects the Paraşüt account through OAuth and tests
 * the connection (docs/06-panels/blueprints/admin-e-invoice-connection.md). The driver is a critical setting and the
 * credentials are secrets (SET-07): the page and every action need both `manage_settings_integrations` and
 * `update_critical_settings`. Secrets are never put into the form; a blank secret keeps the stored one.
 *
 * @property-read Schema $form
 */
final class EInvoiceSettingsPage extends Page
{
    private const array PERMISSIONS = ['manage_settings_integrations', 'update_critical_settings'];

    private const string MANUAL = '';

    #[\Override]
    protected static ?string $slug = 'e-invoice';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** The stored settings as this form was opened (AYR-14, CM-03). */
    #[Locked]
    public string $seenVersion = '';

    public static function getNavigationLabel(): string
    {
        return __('e_invoice.page.title');
    }

    public function getTitle(): string
    {
        return __('e_invoice.page.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && array_all(self::PERMISSIONS, static fn (string $permission): bool => $user->can($permission));
    }

    public function mount(): void
    {
        $code = request()->query('code');
        $state = request()->query('state');

        if (is_string($code) && is_string($state)) {
            $this->finishParasutConnection($code, $state);
        }

        $account = app(ParasutAccount::class);
        $this->seenVersion = $this->storedVersion();
        $this->form->fill([
            'driver' => app(IntegrationSettings::class)->e_invoice_driver ?? self::MANUAL,
            'parasut' => [
                'company_id' => $account->value('company_id'),
                'client_id' => $account->value('client_id'),
                'client_secret' => null,
                'environment' => $account->environment(),
                'api_base_url' => $account->value('api_base_url'),
                'e_invoice_scenario' => $account->scenario(),
                'shipment_title' => $account->value('shipment_title'),
                'shipment_vkn' => $account->value('shipment_vkn'),
            ],
        ]);
    }

    public function content(Schema $schema): Schema
    {
        $status = $this->status();

        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save'),
            Section::make(__('e_invoice.page.status_title'))->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('status_driver')->label(__('e_invoice.page.status_driver'))->state($status['driver']),
                TextEntry::make('status_missing')->label(__('e_invoice.page.status_missing'))->badge()
                    ->color($status['missing'] === [] ? 'success' : 'warning')
                    ->state($status['missing'] === [] ? (string) __('e_invoice.page.none') : ParasutCredentialNames::listed($status['missing'])),
                TextEntry::make('status_account')->label(__('e_invoice.page.status_account'))->badge()
                    ->color($status['connected'] ? 'success' : 'gray')
                    ->state($status['connected'] ? (string) __('e_invoice.page.status_connected') : (string) __('e_invoice.page.status_not_connected')),
                TextEntry::make('last_test')->label(__('order_ops.e_invoice_health.last_test'))->state(fn (): string => app(EInvoiceHealth::class)->lastTestLine()),
                TextEntry::make('problem_invoices')->label(__('order_ops.e_invoice_health.problems'))->state(static fn (): int => app(EInvoiceHealth::class)->problemCount())
                    ->badge()->color(static fn (int $state): string => $state === 0 ? 'success' : 'danger')
                    ->url(static fn (): ?string => InvoiceResource::canViewAny() ? InvoiceResource::getUrl('index', ['tab' => 'failed']) : null),
                TextEntry::make('redirect_uri')->label(__('e_invoice.page.redirect_uri'))->state($status['redirect_uri'])->copyable()
                    ->helperText(__('e_invoice.page.redirect_uri_help')),
            ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $providers = app(InvoiceProviders::class);
        $options = [self::MANUAL => __('e_invoice.page.manual')];

        foreach ($providers->names() as $name) {
            $options[$name] = __('e_invoice.drivers.'.$name);
        }

        $unavailable = array_filter(array_map($providers->unavailableReason(...), $providers->names()));

        return $schema->components([
            Section::make()->schema([
                Select::make('driver')
                    ->label(__('e_invoice.page.driver'))
                    ->options($options)
                    ->selectablePlaceholder(false)
                    ->live()
                    ->disableOptionWhen(static fn (string $value): bool => $providers->unavailableReason($value) !== null)
                    ->rule(Rule::in([self::MANUAL, ...$providers->selectable()]))
                    ->helperText(implode(' ', [__('e_invoice.page.driver_help'), ...array_map(static fn (string $reason): string => (string) __('e_invoice.unavailable.'.$reason), $unavailable)])),
            ]),
            Section::make(__('e_invoice.page.section_parasut'))
                ->visible(static fn (Get $get): bool => $get('driver') === ParasutAccount::DRIVER)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('parasut.company_id')->label(__('e_invoice.page.company_id'))->required()->rule('digits_between:1,20'),
                    TextInput::make('parasut.client_id')->label(__('e_invoice.page.client_id'))->required()->maxLength(255),
                    TextInput::make('parasut.client_secret')->label(__('e_invoice.page.client_secret'))->password()->revealable()->autocomplete('new-password')->maxLength(255)->helperText(__('e_invoice.page.secret_hint')),
                    Select::make('parasut.environment')->label(__('e_invoice.page.environment'))->required()->live()->selectablePlaceholder(false)
                        ->options(collect(array_keys(config()->array('invoicing.parasut.environments')))->mapWithKeys(static fn (string $name): array => [$name => (string) __('e_invoice.page.environments.'.$name)])->all()),
                    TextInput::make('parasut.api_base_url')->label(__('e_invoice.page.api_base_url'))->url()->maxLength(255)->helperText(__('e_invoice.page.api_base_url_help'))
                        ->visible(static fn (Get $get): bool => config('invoicing.parasut.environments.'.$get('parasut.environment').'.api_base_url') === null)
                        ->required(static fn (Get $get): bool => config('invoicing.parasut.environments.'.$get('parasut.environment').'.api_base_url') === null),
                    Select::make('parasut.e_invoice_scenario')->label(__('e_invoice.page.scenario'))->required()->selectablePlaceholder(false)
                        ->options(collect(config()->array('invoicing.parasut.scenarios'))->mapWithKeys(static fn (string $name): array => [$name => (string) __('e_invoice.page.scenarios.'.$name)])->all()),
                    TextInput::make('parasut.shipment_title')->label(__('e_invoice.page.shipment_title'))->maxLength(255)->helperText(__('e_invoice.page.shipment_help')),
                    TextInput::make('parasut.shipment_vkn')->label(__('e_invoice.page.shipment_vkn'))->rule('digits_between:10,11'),
                ]),
        ])->statePath('data');
    }

    public function save(): void
    {
        if (! $this->authorized()) {
            return;
        }

        if ($this->seenVersion !== $this->storedVersion()) {
            Notification::make()->danger()->persistent()->title(__('settings_flow.stale'))->send();

            return;
        }

        $values = $this->form->getState();
        $driver = is_string($values['driver'] ?? null) && $values['driver'] !== self::MANUAL ? $values['driver'] : null;
        app(EInvoiceSettingsWriter::class)->save($driver, $driver === ParasutAccount::DRIVER ? (array) ($values['parasut'] ?? []) : []);
        $this->seenVersion = $this->storedVersion();
        app(AuditLogger::class)->record('invoice', 'settings_saved', 'E-invoice integrator settings saved', ['driver' => $driver ?? 'manual'], null, Auth::user());

        Notification::make()->success()->title(__('e_invoice.page.saved'))->send();
    }

    /**
     * @return array{driver: string, missing: list<string>, connected: bool, redirect_uri: string}
     */
    public function status(): array
    {
        $driver = app(IntegrationSettings::class)->e_invoice_driver;
        $account = app(ParasutAccount::class);
        $needed = $driver === null ? [] : array_map(strval(...), config()->array('invoicing.credentials.'.$driver, []));

        return [
            'driver' => $driver === null ? (string) __('e_invoice.page.manual') : (string) __('e_invoice.drivers.'.$driver),
            'missing' => array_values(array_filter($needed, static fn (string $key): bool => $account->value($key) === null)),
            'connected' => $account->value('refresh_token') !== null,
            'redirect_uri' => self::getUrl(),
        ];
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label(__('e_invoice.page.save'))
                ->requiresConfirmation()
                ->modalHeading(__('e_invoice.page.confirm_heading'))
                ->modalDescription(fn (): string => $this->confirmDescription())
                ->action(fn () => $this->save()),
            Action::make('connectParasut')
                ->label(__('e_invoice.page.connect'))
                ->color('gray')
                ->visible(static fn (): bool => self::parasutReadyToConnect())
                ->action(function (): void {
                    if ($this->authorized() && self::parasutReadyToConnect()) {
                        $this->redirect(app(ParasutAuthorization::class)->start(self::getUrl()));
                    }
                }),
            Action::make('testConnection')
                ->label(__('e_invoice.page.test'))
                ->tooltip(__('e_invoice.page.test_hint'))
                ->color('gray')
                ->visible(static fn (): bool => app(InvoiceProviders::class)->current() instanceof EInvoiceProvider)
                ->action(fn () => $this->testConnection()),
        ];
    }

    private function testConnection(): void
    {
        $provider = app(InvoiceProviders::class)->current();

        if (! $this->authorized() || ! $provider instanceof EInvoiceProvider) {
            return;
        }

        $check = $provider->checkConnection();
        app(AuditLogger::class)->record('invoice', 'connection_tested', 'E-invoice integrator connection tested', ['driver' => $provider->key(), 'ok' => $check->ok], null, Auth::user());
        $notification = Notification::make()->title(__($check->ok ? 'e_invoice.page.test_ok' : 'e_invoice.page.test_failed'))->body($check->message);
        ($check->ok ? $notification->success() : $notification->danger())->send();
    }

    private function storedVersion(): string
    {
        return app(SettingsVersion::class)->of(IntegrationSettings::group());
    }

    /**
     * The confirmation names the environment the documents will go to from now on.
     */
    private function confirmDescription(): string
    {
        $driver = data_get($this->data, 'driver');
        $environment = data_get($this->data, 'parasut.environment');
        $text = (string) __('e_invoice.page.confirm');

        return $driver === ParasutAccount::DRIVER && is_string($environment)
            ? $text.' '.__('order_ops.e_invoice_health.target', ['environment' => __('e_invoice.page.environments.'.$environment)])
            : $text;
    }

    /**
     * The return from Paraşüt: authorization first, then the state check and the token exchange; the query is dropped either way.
     */
    private function finishParasutConnection(string $code, string $state): void
    {
        if ($this->authorized()) {
            try {
                app(ParasutAuthorization::class)->complete($code, $state);
                app(AuditLogger::class)->record('invoice', 'account_connected', 'Paraşüt account connected', [], null, Auth::user());
                Notification::make()->success()->title(__('e_invoice.page.connected'))->send();
            } catch (InvoiceException|IntegratorBusyException $exception) {
                Notification::make()->danger()->title(__('e_invoice.page.connect_failed'))->body($exception instanceof InvoiceException ? $exception->userMessage() : (string) __('failures.invoice.generic'))->send();
            }
        }

        $this->redirect(self::getUrl());
    }

    private function authorized(): bool
    {
        if (self::canAccess()) {
            return true;
        }

        Notification::make()->danger()->title(__('e_invoice.page.denied'))->send();

        return false;
    }

    private static function parasutReadyToConnect(): bool
    {
        $account = app(ParasutAccount::class);

        return app(IntegrationSettings::class)->e_invoice_driver === ParasutAccount::DRIVER && $account->value('client_id') !== null && $account->value('client_secret') !== null;
    }
}
