<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Exceptions\Media\MediaException;
use App\Models\Media;
use App\Services\Audit\AuditLogger;
use App\Services\Media\MediaConversionStatus;
use App\Services\Media\MediaFolders;
use App\Services\Media\MediaRenamer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The single-file work of ICR-45: rename (the old address is redirected), change folder, archive and download; plus a retry for
 * conversions the queue did not finish. Each checks its permission on the server before it changes anything.
 */
final class MediaRecordActions
{
    public static function group(): ActionGroup
    {
        return ActionGroup::make([self::rename(), self::folder(), self::download(), self::archive(), self::unarchive(), self::retry()]);
    }

    private static function rename(): Action
    {
        return Action::make('rename')->label(__('media_admin.rename'))->icon(Heroicon::OutlinedPencilSquare)
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->modalDescription(__('media_admin.rename_hint'))
            ->fillForm(static fn (Media $record): array => ['name' => $record->name])
            ->schema([TextInput::make('name')->label(__('media_admin.base_name'))->required()->maxLength(120)])
            ->action(static function (Media $record, array $data): void {
                MediaGuard::require('Update');
                $old = $record->file_name;

                try {
                    app(MediaRenamer::class)->rename($record, (string) $data['name']);
                } catch (MediaException $exception) {
                    Notification::make()->danger()->title(__('media_admin.errors.'.$exception->reason))->send();

                    return;
                }

                self::audit($record, 'renamed', 'Media file renamed', ['from' => $old, 'to' => $record->file_name]);
            });
    }

    private static function folder(): Action
    {
        return Action::make('moveOne')->label(__('media_admin.change_folder'))->icon(Heroicon::OutlinedFolder)
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->fillForm(static fn (Media $record): array => ['folder_id' => $record->folder_id])
            ->schema([Select::make('folder_id')->label(__('media_library.folder'))->searchable()->placeholder(__('media_library.no_folder'))->options(static fn (): array => app(MediaFolders::class)->options())])
            ->action(static function (Media $record, array $data): void {
                MediaGuard::require('Update');
                $folderId = isset($data['folder_id']) && $data['folder_id'] !== '' ? (int) $data['folder_id'] : null;
                $record->forceFill(['folder_id' => $folderId])->save();
                self::audit($record, 'moved', 'Media moved to a folder', ['folder_id' => $folderId]);
            });
    }

    private static function download(): Action
    {
        return Action::make('download')->label(__('media_admin.download'))->icon(Heroicon::OutlinedArrowDownTray)
            ->visible(static fn (): bool => MediaGuard::can('View'))
            ->action(static function (Media $record): StreamedResponse {
                MediaGuard::require('View');

                return Storage::disk($record->disk)->download($record->getPathRelativeToRoot(), $record->file_name);
            });
    }

    private static function archive(): Action
    {
        return Action::make('archive')->label(__('media_admin.archive'))->icon(Heroicon::OutlinedArchiveBox)->requiresConfirmation()->modalDescription(__('media_admin.archive_hint'))
            ->visible(static fn (Media $record): bool => $record->archived_at === null && MediaGuard::can('Update'))
            ->action(static function (Media $record): void {
                MediaGuard::require('Update');
                $record->forceFill(['archived_at' => now()])->save();
                self::audit($record, 'archived', 'Media file archived', []);
            });
    }

    private static function unarchive(): Action
    {
        return Action::make('unarchive')->label(__('media_admin.unarchive'))->icon(Heroicon::OutlinedArchiveBoxXMark)
            ->visible(static fn (Media $record): bool => $record->archived_at !== null && MediaGuard::can('Update'))
            ->action(static function (Media $record): void {
                MediaGuard::require('Update');
                $record->forceFill(['archived_at' => null])->save();
                self::audit($record, 'unarchived', 'Media file taken out of the archive', []);
            });
    }

    private static function retry(): Action
    {
        return Action::make('retryConversions')->label(__('media_admin.retry_conversions'))->icon(Heroicon::OutlinedArrowPath)
            ->visible(static function (Media $record): bool {
                $status = app(MediaConversionStatus::class)->of($record);

                return $status['done'] < $status['expected'] && MediaGuard::can('Update');
            })
            ->action(static function (Media $record): void {
                MediaGuard::require('Update');
                app(MediaConversionStatus::class)->retry($record);
                Notification::make()->success()->title(__('media_admin.retry_started'))->send();
            });
    }

    /**
     * @param  array<string, mixed>  $change
     */
    private static function audit(Media $media, string $event, string $description, array $change): void
    {
        app(AuditLogger::class)->record('media', $event, $description, $change + ['ids' => [$media->id]], null, Auth::user());
        Notification::make()->success()->title(__('media_library.done'))->send();
    }
}
