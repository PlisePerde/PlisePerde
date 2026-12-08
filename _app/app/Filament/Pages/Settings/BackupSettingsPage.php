<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Pages\BackupArchive;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\Drive\DriveConnectionTest;
use App\Services\Backup\RetentionImpact;
use App\Settings\BackupSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Backup settings. Keeping fewer archives deletes old ones at the next cleanup, so it is confirmed apart, with the number (CK-03).
 */
final class BackupSettingsPage extends GroupSettingsPage
{
    use ShowsMenuTabs;

    private const array RETENTION_KEYS = ['retention_count', 'drive_retention_count'];

    #[\Override]
    protected static ?string $slug = 'backup';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public bool $fewerArchivesConfirmed = false;

    protected static function group(): string
    {
        return 'backup';
    }

    public function getSubheading(): ?string
    {
        $destinations = array_values(array_filter((array) ($this->data[self::group()]['destinations'] ?? [])));

        return ($destinations === [] || $destinations === [BackupDestinations::LOCAL]) && ! (bool) ($this->data[self::group()]['drive_enabled'] ?? false) ? (string) __('settings_flow.only_local_backup') : null;
    }

    /**
     * @return array<Action>
     */
    #[\Override]
    protected function getHeaderActions(): array
    {
        return [
            ...parent::getHeaderActions(),
            Action::make('testDrive')->label(__('order_ops.drive.test'))->color('gray')->visible(static fn (): bool => self::canAccess() && app(BackupSettings::class)->drive_enabled)
                ->action(static function (): void {
                    abort_unless(self::canAccess(), 403);
                    $problem = app(DriveConnectionTest::class)->problem();
                    $problem === null
                        ? Notification::make()->success()->title(__('order_ops.drive.works'))->send()
                        : Notification::make()->danger()->persistent()->title(__('order_ops.drive.failed'))->body($problem)->send();
                }),
            Action::make('openArchive')->label(__('order_ops.drive.archive'))->color('gray')->visible(static fn (): bool => BackupArchive::canAccess())->url(static fn (): string => BackupArchive::getUrl()),
        ];
    }

    #[\Override]
    public function save(): void
    {
        if (! $this->fewerArchivesConfirmed && $this->keepsFewer()) {
            $this->askFirst('confirmFewerArchives');

            return;
        }

        parent::save();
        $this->fewerArchivesConfirmed = false;
    }

    public function confirmFewerArchivesAction(): Action
    {
        return Action::make('confirmFewerArchives')
            ->requiresConfirmation()
            ->modalHeading(__('settings_flow.fewer_archives_heading'))
            ->modalDescription(fn (): string => $this->consequence())
            ->modalSubmitActionLabel(__('settings_flow.fewer_archives_confirm'))
            ->color('danger')
            ->action(function (): void {
                abort_unless(self::canAccess(), 403);
                $this->fewerArchivesConfirmed = true;
                $this->save();
            });
    }

    private function keepsFewer(): bool
    {
        return self::canAccess() && array_any(self::RETENTION_KEYS, function (string $key): bool {
            $typed = $this->data[self::group()][$key] ?? null;

            return is_numeric($typed) && (int) $typed >= 1 && (int) $typed < app(BackupSettings::class)->{$key};
        });
    }

    private function consequence(): string
    {
        $count = (int) ($this->data[self::group()]['retention_count'] ?? 0);

        if ($count >= app(BackupSettings::class)->retention_count) {
            return (string) __('settings_flow.fewer_drive_archives');
        }

        $removed = app(RetentionImpact::class)->removedWith($count);

        return $removed === null ? (string) __('settings_flow.fewer_archives_unknown') : (string) __('settings_flow.fewer_archives', ['count' => $removed]);
    }
}
