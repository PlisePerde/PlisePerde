<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\BackupType;
use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Pages\Settings\BackupSettingsPage;
use App\Filament\Widgets\Operations\BackupRunsTableWidget;
use App\Jobs\RunBackupJob;
use App\Jobs\ShipBackupToDriveJob;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\BackupFile;
use App\Services\Backup\Drive\DriveBackupShipper;
use App\Services\Backup\Drive\DriveErrorText;
use App\Services\Backup\Drive\DriveState;
use App\Services\Backup\Drive\DriveStatus;
use App\Services\Backup\Health\BackupHealthChecker;
use App\Services\Backup\Health\HealthIssue;
use App\Services\Backup\Health\HealthReport;
use App\Services\Backup\Restore\RehearsalLog;
use App\Services\Localization\ShopClock;
use App\Settings\BackupSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\UnorderedList;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

/**
 * Backup status, "back up now" and the Google Drive copy (docs/06-panels/blueprints/admin-backup.md). Needs `manage_backups`, checked again
 * inside every action. Archives are never offered for download (BCK-15).
 */
final class BackupArchive extends Page implements HasTable
{
    use InteractsWithTable;
    use ShowsMenuTabs;

    private const string PERMISSION = 'manage_backups';

    private ?HealthReport $report = null;

    #[\Override]
    protected static ?string $slug = 'backup-archive';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can(self::PERMISSION);
    }

    public static function getNavigationLabel(): string
    {
        return __('backup.page.title');
    }

    public function getTitle(): string
    {
        return __('backup.page.title');
    }

    public function content(Schema $schema): Schema
    {
        $report = $this->report();

        return $schema->components([
            Callout::make($report->healthy() ? __('backup.page.healthy') : __('backup.page.problem'))
                ->color($report->healthy() ? 'success' : 'danger')
                ->icon($report->healthy() ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle),
            EmbeddedTable::make(),
            $this->recoverySection(),
            $this->driveSection(),
            $this->problemList(__('backup.page.issues'), $report->displayLines(), 'danger'),
            $this->problemList(__('backup.page.warnings'), $report->warnings, 'warning'),
            Text::make(__('backup.page.help'))->color('gray'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => array_column($this->rows(), null, 'key'))
            ->columns([
                TextColumn::make('type')->label(__('backup.page.type'))->formatStateUsing(static fn (string $state): string => (string) __('backup.page.types.'.$state)),
                TextColumn::make('last_backup')->label(__('backup.page.last_backup'))
                    ->state(static fn (array $record): string => $record['file'] instanceof BackupFile ? app(ShopClock::class)->panelDateTime($record['file']->createdAt) : (string) __('backup.page.none')),
                TextColumn::make('age_hours')->label(__('backup.page.age_hours'))->placeholder('—'),
                TextColumn::make('size')->label(__('backup.page.size'))
                    ->state(static fn (array $record): ?string => $record['file'] instanceof BackupFile ? Number::fileSize($record['file']->sizeBytes) : null)->placeholder('—'),
                TextColumn::make('destination')->label(__('backup.page.destination'))
                    ->state(static fn (array $record): string => BackupDestinations::label((string) $record['destination'])),
                TextColumn::make('status')->label(__('backup.page.status'))->badge()
                    ->state(fn (array $record): string => (string) __('backup.page.'.$this->rowStatus($record)))
                    ->color(fn (array $record): string => ['healthy' => 'success', 'none' => 'gray', 'problem' => 'danger'][$this->rowStatus($record)]),
            ])
            ->paginated(false)
            // A backup started here runs in the queue, so the status refreshes by itself.
            ->poll('30s');
    }

    /**
     * What a recovery would look like today: the oldest point still restorable and the last rehearsal's measured times.
     */
    private function recoverySection(): Section
    {
        $clock = app(ShopClock::class);
        $oldest = $this->oldestRecoverableAt();
        $rehearsal = app(RehearsalLog::class)->lastSuccessful();

        return Section::make(__('admin_ops.recovery.heading'))->columns(['default' => 1, 'md' => 2])->schema([
            TextEntry::make('recovery_oldest')->label(__('admin_ops.recovery.oldest'))->state($oldest instanceof CarbonImmutable ? $clock->panelDateTime($oldest) : __('admin_ops.recovery.none')),
            TextEntry::make('recovery_rehearsal')->label(__('admin_ops.recovery.last_rehearsal'))->state($rehearsal === null ? __('admin_ops.recovery.never') : $clock->panelDateTime(CarbonImmutable::parse($rehearsal['at']))),
            TextEntry::make('recovery_rto')->label(__('admin_ops.recovery.rto'))->state($rehearsal['rto_seconds'] ?? null)->formatStateUsing(static fn (float $state): string => trans()->string('admin_ops.recovery.seconds', ['count' => (int) ceil($state)]))->placeholder('—'),
            TextEntry::make('recovery_rpo')->label(__('admin_ops.recovery.rpo'))->state($rehearsal['rpo_minutes'] ?? null)->formatStateUsing(static fn (int $state): string => trans()->string('admin_ops.recovery.minutes', ['count' => $state]))->placeholder('—'),
        ]);
    }

    private function oldestRecoverableAt(): ?CarbonImmutable
    {
        $destinations = app(BackupDestinations::class);
        $oldest = null;

        foreach (BackupType::cases() as $type) {
            foreach ($type->includesDatabase() ? $destinations->list($type) : [] as $file) {
                if ($oldest === null || $file->createdAt->lessThan($oldest)) {
                    $oldest = $file->createdAt;
                }
            }
        }

        return $oldest;
    }

    private function driveSection(): Section
    {
        $drive = $this->drive();

        return Section::make(__('backup_drive.page.heading'))
            ->description(__('backup_drive.page.help'))
            ->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('drive_status')->label(__('backup_drive.page.status'))->state(__('backup_drive.page.states.'.$drive->state))->badge()
                    ->color($drive->lastError !== null ? 'danger' : ($drive->enabled() ? 'success' : 'gray')),
                TextEntry::make('drive_interval')->label(__('backup_drive.page.interval'))->state(trans_choice('backup_drive.page.interval_days', $drive->intervalDays, ['days' => $drive->intervalDays])),
                TextEntry::make('drive_last_success')->label(__('backup_drive.page.last_success'))->state($drive->lastSuccessAt instanceof CarbonImmutable ? app(ShopClock::class)->panelDateTime($drive->lastSuccessAt) : __('backup_drive.page.never')),
                TextEntry::make('drive_file')->label(__('backup_drive.page.file'))->state($drive->lastFile)->visible($drive->lastFile !== null),
                TextEntry::make('drive_last_attempt')->label(__('backup_drive.page.last_attempt'))->state($drive->lastAttemptAt instanceof CarbonImmutable ? app(ShopClock::class)->panelDateTime($drive->lastAttemptAt) : null)->visible($drive->lastAttemptAt instanceof CarbonImmutable),
                TextEntry::make('drive_last_error')->label(__('backup_drive.page.last_error'))->state($drive->lastError === null ? null : DriveErrorText::of($drive->lastError))->color('danger')->visible($drive->lastError !== null),
                TextEntry::make('drive_next_upload')->label(__('backup_drive.page.next_upload'))->visible($drive->enabled())
                    ->state(($due = $drive->nextDueAt(now('UTC')->toImmutable())) instanceof CarbonImmutable ? app(ShopClock::class)->panelDateTime($due) : __('backup_drive.page.now')),
            ]);
    }

    /**
     * @param  list<string>  $lines
     */
    private function problemList(string $heading, array $lines, string $color): Callout
    {
        return Callout::make($heading)
            ->color($color)
            ->visible($lines !== [])
            ->footer([UnorderedList::make(array_map(Text::make(...), $lines))]);
    }

    /**
     * One row per type and destination: an old copy at one destination is not hidden by a fresh one at another (DA-02).
     *
     * @return list<array{key: string, type: string, destination: string, file: ?BackupFile, age_hours: ?int}>
     */
    public function rows(): array
    {
        $destinations = app(BackupDestinations::class);
        $rows = [];

        foreach (BackupType::cases() as $type) {
            foreach (app(BackupConfig::class)->destinations() as $destination) {
                $file = $destinations->list($type, $destination)[0] ?? null;
                $rows[] = ['key' => $type->value.':'.$destination, 'type' => $type->value, 'destination' => $destination, 'file' => $file, 'age_hours' => $file instanceof BackupFile ? (int) floor($file->createdAt->diffInMinutes(now('UTC')) / 60) : null];
            }
        }

        return $rows;
    }

    /**
     * A row with no archive is never "healthy" (T2-AFAR-002): it is "no backup" unless it is the daily type, whose absence is a problem.
     *
     * @param  array<string, mixed>  $row
     * @return 'healthy'|'none'|'problem'
     */
    private function rowStatus(array $row): string
    {
        if (! $this->rowHealthy($row)) {
            return 'problem';
        }

        return $row['file'] instanceof BackupFile ? 'healthy' : 'none';
    }

    /**
     * The daily type also has to be present and recent at every destination of its own.
     *
     * @param  array<string, mixed>  $row
     */
    private function rowHealthy(array $row): bool
    {
        if (! $this->typeHealthy((string) $row['type'])) {
            return false;
        }

        $config = app(BackupConfig::class);

        return $row['type'] !== app(BackupSettings::class)->daily_type || (is_int($row['age_hours']) && $row['age_hours'] <= $config->maxAgeHours());
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [BackupRunsTableWidget::class];
    }

    /**
     * A backup type is healthy while the health check raised no failure for it (the page-wide verdict stays in the callout).
     */
    private function typeHealthy(string $type): bool
    {
        return array_all($this->report()->issues, fn (HealthIssue $issue): bool => $issue->type !== $type);
    }

    /**
     * The health check touches the backup destinations, so it runs once per Livewire request and every part of the page shares the result.
     */
    public function report(): HealthReport
    {
        return $this->report ??= app(BackupHealthChecker::class)->check();
    }

    public function drive(): DriveStatus
    {
        return DriveStatus::read(app(BackupSettings::class), app(DriveState::class));
    }

    public function sendToDrive(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can(self::PERMISSION), 403);
        // The hidden action is not the guard: a direct Livewire call for a switched-off copy is refused before anything is recorded.
        abort_unless($this->drive()->enabled(), 403);

        // The same refusal as "back up now": without the archive password the upload would only fail in the queue (BCK-02).
        if (! app(DriveBackupShipper::class)->hasArchivePassword()) {
            Notification::make()->title(__('backup.page.password_missing'))->danger()->send();

            return;
        }

        app(AuditLogger::class)->record('backup', 'backup_drive_started', 'Google Drive upload started from the panel', [], null, $user);
        ShipBackupToDriveJob::dispatch($user->id);
        Notification::make()->title(__('backup_drive.page.started'))->success()->send();
    }

    public function start(BackupType $type): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->can(self::PERMISSION), 403);

        // Without the archive password the job would only fail in the queue (BCK-02), so say so before anything is queued.
        if (trim((string) app(BackupSettings::class)->archive_password) === '') {
            Notification::make()->title(__('backup.page.password_missing'))->danger()->send();

            return;
        }

        app(AuditLogger::class)->record('backup', 'backup_started', 'Backup started from the panel', ['type' => $type->value], null, $user);
        RunBackupJob::dispatch($type, $user->id);
        Notification::make()->title(__('backup.page.started'))->success()->send();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        $backups = array_map(
            fn (BackupType $type): Action => Action::make('backup_'.$type->value)
                ->label(__('backup.page.run', ['type' => __('backup.page.types.'.$type->value)]))
                ->requiresConfirmation()
                ->modalDescription(__('backup.page.confirm'))
                ->action(fn () => $this->start($type)),
            BackupType::cases(),
        );

        return [
            ...$backups,
            Action::make('shipToDrive')
                ->label(__('backup_drive.page.send'))
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->visible(fn (): bool => $this->drive()->enabled())
                ->requiresConfirmation()
                ->modalDescription(__('backup_drive.page.confirm'))
                ->action(fn () => $this->sendToDrive()),
            Action::make('openSettings')->label(__('order_ops.drive.settings'))->color('gray')->visible(static fn (): bool => BackupSettingsPage::canAccess())->url(static fn (): string => BackupSettingsPage::getUrl()),
        ];
    }
}
