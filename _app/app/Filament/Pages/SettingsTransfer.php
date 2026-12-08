<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\StaffRole;
use App\Filament\Support\ExportPasswordField;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingsCatalog;
use App\Services\Settings\SettingsExporter;
use App\Services\Settings\SettingsImporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Moves the settings of one installation to another as a JSON file (docs/06-panels/blueprints/admin-settings-transfer.md): the same
 * exporter and importer as `settings:export` and `settings:import`. Secrets never leave the installation, a file is checked first
 * and applied all or nothing. Super admin only; every export and import is written to the audit log.
 */
final class SettingsTransfer extends Page
{
    /** The sections of a check report, in the order they are shown. */
    private const array LISTS = ['changes', 'invalid', 'ignored', 'secrets', 'missing_files'];

    #[\Override]
    protected static ?string $slug = 'settings-transfer';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    /** The checked file, kept on the server side of the component: the import plans it again before it writes anything. */
    #[Locked]
    public ?string $checkedFile = null;

    /** @var array{changes: array<string, array{old: mixed, new: mixed}>, ignored: list<string>, invalid: array<string, string>, secrets: list<string>, missing_files: array<string, string>}|null */
    #[Locked]
    public ?array $summary = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasRole(StaffRole::SuperAdmin->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('settings_transfer.title');
    }

    public function getTitle(): string
    {
        return __('settings_transfer.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('settings_transfer.help_title'))->description(__('settings_transfer.help'))->info(),
            ...$this->reportComponents(),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')->label(__('settings_transfer.export'))->icon(Heroicon::OutlinedArrowDownTray)->authorize(static fn (): bool => self::canAccess())
                ->modalHeading(__('settings_transfer.export'))->modalDescription(__('settings_transfer.export_help'))
                ->schema([
                    CheckboxList::make('groups')->label(__('settings_transfer.groups'))->helperText(__('settings_transfer.groups_hint'))->options(static fn (): array => array_map(static fn (string $group): string => Lang::has('admin.settings.pages.'.$group) ? (string) __('admin.settings.pages.'.$group) : $group, array_combine(array_keys(app(SettingsCatalog::class)->classesByGroup()), array_keys(app(SettingsCatalog::class)->classesByGroup()))))->columns(['default' => 2, 'md' => 3]),
                    Toggle::make('include_critical')->label(__('settings_transfer.include_critical'))->helperText(__('settings_transfer.include_critical_hint')),
                    ExportPasswordField::make(),
                ])
                ->action(fn (array $data): StreamedResponse => $this->download($data)),
            Action::make('check')->label(__('settings_transfer.check'))->icon(Heroicon::OutlinedMagnifyingGlass)->color('gray')->authorize(static fn (): bool => self::canAccess())
                ->modalHeading(__('settings_transfer.import'))->modalDescription(__('settings_transfer.help'))
                ->schema([
                    Textarea::make('content')->label(__('settings_transfer.file'))->helperText(__('settings_transfer.file_hint'))->required()->rows(14)
                        ->extraAttributes(['class' => 'tabular-nums'])->maxLength(config()->integer('exports.settings_transfer_max_kilobytes') * 1024),
                ])
                ->action(fn (array $data) => $this->check((string) ($data['content'] ?? ''))),
            Action::make('apply')->label(__('settings_transfer.apply'))->icon(Heroicon::OutlinedCheck)->color('danger')
                ->visible(fn (): bool => $this->summary !== null && $this->summary['invalid'] === [] && $this->summary['changes'] !== [])
                ->requiresConfirmation()->modalDescription(__('settings_transfer.apply_confirm'))
                ->schema(fn (): array => $this->criticalKeysInSummary() === [] ? [] : [
                    Checkbox::make('confirm_critical')->label(__('settings_transfer.confirm_critical', ['keys' => implode(', ', $this->criticalKeysInSummary())]))->accepted()->validationMessages(['accepted' => __('settings_transfer.critical_unconfirmed')]),
                ])
                ->action(fn (array $data) => $this->apply((bool) ($data['confirm_critical'] ?? false))),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function download(array $data): StreamedResponse
    {
        $actor = $this->actor();
        /** @var list<string> $groups */
        $groups = array_values(array_filter((array) ($data['groups'] ?? []), is_string(...)));
        $includeCritical = (bool) ($data['include_critical'] ?? false);
        $json = json_encode(app(SettingsExporter::class)->export($groups, $includeCritical), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        app(AuditLogger::class)->record('settings', 'settings_exported', 'Settings exported', ['groups' => $groups, 'include_critical' => $includeCritical], null, $actor);

        return response()->streamDownload(static function () use ($json): void {
            echo $json.PHP_EOL;
        }, 'settings-'.now()->utc()->format('Ymd-His').'.json', ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    /**
     * Reads the pasted file content and shows what applying it would change, without writing anything.
     */
    public function check(string $contents): void
    {
        $this->actor();
        $this->checkedFile = null;
        $this->summary = null;

        try {
            $report = app(SettingsImporter::class)->plan($this->decode($contents));
        } catch (InvalidArgumentException|\JsonException) {
            Notification::make()->danger()->title(__('settings_transfer.unreadable'))->send();

            return;
        }

        $this->checkedFile = $contents;
        $this->summary = ['changes' => $report->changes, 'ignored' => $report->ignored, 'invalid' => $report->invalid, 'secrets' => $report->secretsToFill, 'missing_files' => $report->missingFiles];
    }

    /**
     * Plans the checked file again (the settings may have changed meanwhile) and applies it all or nothing.
     */
    public function apply(bool $criticalConfirmed = false): void
    {
        $actor = $this->actor();

        if ($this->checkedFile === null) {
            return;
        }

        $importer = app(SettingsImporter::class);

        try {
            $report = $importer->plan($this->decode($this->checkedFile));
        } catch (InvalidArgumentException|\JsonException) {
            Notification::make()->danger()->title(__('settings_transfer.unreadable'))->send();

            return;
        }

        if (! $report->canApply()) {
            $this->summary = ['changes' => $report->changes, 'ignored' => $report->ignored, 'invalid' => $report->invalid, 'secrets' => $report->secretsToFill, 'missing_files' => $report->missingFiles];

            return;
        }

        if ($report->criticalKeys() !== [] && ! $criticalConfirmed) {
            Notification::make()->danger()->title(__('settings_transfer.critical_unconfirmed'))->send();

            return;
        }

        $importer->apply($report);
        app(AuditLogger::class)->record('settings', 'settings_imported', 'Settings imported', ['keys' => array_keys($report->changes)], null, $actor);
        $this->checkedFile = null;
        $this->summary = null;
        Notification::make()->success()->title(trans_choice('settings_transfer.applied', count($report->changes), ['count' => count($report->changes)]))->send();
    }

    /**
     * @return list<string>
     */
    private function criticalKeysInSummary(): array
    {
        return array_values(array_intersect(array_keys($this->summary['changes'] ?? []), SettingsExporter::CRITICAL_KEYS));
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $contents): array
    {
        $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($payload)) {
            throw new InvalidArgumentException('The file must contain a JSON object.');
        }

        return $payload;
    }

    private function actor(): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && self::canAccess(), 403);

        return $actor;
    }

    /**
     * The components read the result when the page is drawn, not when its schema is built: a check made in the same request shows at once.
     *
     * @return list<Callout|Text|UnorderedList>
     */
    private function reportComponents(): array
    {
        $components = [
            Callout::make(fn (): string => $this->summary === null ? '' : trans_choice('settings_transfer.report', count($this->summary['changes']), ['count' => count($this->summary['changes']), 'ignored' => count($this->summary['ignored']), 'invalid' => count($this->summary['invalid'])]))
                ->color(fn (): string => $this->summary !== null && $this->summary['invalid'] !== [] ? 'danger' : 'success')
                ->visible(fn (): bool => $this->summary !== null),
        ];

        foreach (self::LISTS as $kind) {
            $components[] = Text::make(__('settings_transfer.lists.'.$kind))->weight(FontWeight::Bold)->visible(fn (): bool => $this->lines($kind) !== []);
            $components[] = UnorderedList::make(fn (): array => $this->lines($kind))->visible(fn (): bool => $this->lines($kind) !== []);
        }

        return $components;
    }

    /**
     * @return list<string>
     */
    private function lines(string $kind): array
    {
        if ($this->summary === null) {
            return [];
        }

        $values = static fn (mixed $value): string => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $pairs = static fn (array $items): array => array_map(static fn (string $key, string $text): string => $key.': '.$text, array_keys($items), $items);

        return match ($kind) {
            'changes' => array_map(static fn (string $key, array $change): string => $key.': '.$values($change['old']).' → '.$values($change['new']), array_keys($this->summary['changes']), $this->summary['changes']),
            'invalid' => $pairs($this->summary['invalid']),
            'ignored' => $this->summary['ignored'],
            'secrets' => $this->summary['secrets'],
            'missing_files' => $pairs($this->summary['missing_files']),
            default => [],
        };
    }
}
