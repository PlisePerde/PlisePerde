<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Exceptions\Media\MediaException;
use App\Models\Media;
use App\Models\MediaTag;
use App\Services\Audit\AuditLogger;
use App\Services\Media\BulkMediaText;
use App\Services\Media\MediaFolders;
use App\Services\Media\MediaTags;
use App\Services\Media\MediaTrash;
use App\Services\Media\MediaUsage;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * The toolbar of the media table, available on any selection (a Shift-click range included). Custom bulk actions are not covered
 * by a policy ability, so each one checks its permission on the server before it changes anything (ICR-44, ICR-47, ICR-49).
 */
final class MediaBulkActions
{
    /**
     * @return list<BulkActionGroup>
     */
    public static function all(): array
    {
        return [BulkActionGroup::make([self::move(), self::text(), self::locale(), self::tag(), self::untag(), self::trash(), self::restore(), self::deleteForever()])];
    }

    /**
     * @param  Collection<int, Media>  $records
     * @param  array<string, mixed>  $change
     */
    private static function audit(string $event, string $description, Collection $records, array $change): void
    {
        app(AuditLogger::class)->record('media', $event, $description, $change + ['count' => $records->count(), 'ids' => $records->pluck('id')->all()], null, Auth::user());
    }

    private static function move(): BulkAction
    {
        return BulkAction::make('move')->label(__('media_library.move'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->schema([Select::make('folder_id')->label(__('media_library.folder'))->searchable()->placeholder(__('media_library.no_folder'))->options(static fn (): array => app(MediaFolders::class)->options())])
            ->action(static function (Collection $records, array $data): void {
                MediaGuard::require('Update');
                $folderId = isset($data['folder_id']) && $data['folder_id'] !== '' ? (int) $data['folder_id'] : null;
                $records->each(static fn (Media $media): bool => $media->forceFill(['folder_id' => $folderId])->save());
                self::audit('bulk_moved', 'Media moved to a folder', $records, ['folder_id' => $folderId]);
                self::done();
            });
    }

    private static function text(): BulkAction
    {
        return BulkAction::make('text')->label(__('media_library.text'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->modalDescription(__('media_library.text_hint'))
            ->schema(static fn (): array => collect(MediaUploadAction::locales())->flatMap(static fn (string $name, string $code): array => [
                TextInput::make('alt.'.$code)->label(__('media_library.alt').' · '.$name)->maxLength(255),
                TextInput::make('title.'.$code)->label(__('media_library.title_field').' · '.$name)->maxLength(255),
            ])->values()->all())
            ->action(static function (Collection $records, array $data): void {
                MediaGuard::require('Update');
                app(BulkMediaText::class)->apply($records, (array) ($data['alt'] ?? []), (array) ($data['title'] ?? []));
                self::done();
            });
    }

    private static function locale(): BulkAction
    {
        return BulkAction::make('locale')->label(__('media_library.set_locale'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->schema([Select::make('locale')->label(__('media_library.locale'))->helperText(__('media_library.locale_hint'))->placeholder(__('media_library.all_locales'))->options(static fn (): array => MediaUploadAction::locales())])
            ->action(static function (Collection $records, array $data): void {
                MediaGuard::require('Update');
                $locale = ($data['locale'] ?? null) ?: null;
                $records->each(static fn (Media $media): bool => $media->forceFill(['locale' => $locale])->save());
                self::audit('bulk_locale_set', 'Media language set', $records, ['locale' => $locale]);
                self::done();
            });
    }

    private static function tag(): BulkAction
    {
        return BulkAction::make('tag')->label(__('media_admin.tag'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->schema([TagsInput::make('tags')->label(__('media_admin.tags'))->required()->suggestions(static fn (): array => array_values(app(MediaTags::class)->options()))->nestedRecursiveRules(['max:'.MediaTag::MAX_LENGTH])])
            ->action(static function (Collection $records, array $data): void {
                MediaGuard::require('Update');
                $ids = app(MediaTags::class)->attach($records, array_values((array) $data['tags']));
                self::audit('bulk_tagged', 'Media tagged', $records, ['tag_ids' => $ids]);
                self::done();
            });
    }

    private static function untag(): BulkAction
    {
        return BulkAction::make('untag')->label(__('media_admin.untag'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Update'))
            ->schema([Select::make('tag_ids')->label(__('media_admin.tags'))->multiple()->required()->options(static fn (): array => app(MediaTags::class)->options())])
            ->action(static function (Collection $records, array $data): void {
                MediaGuard::require('Update');
                $ids = array_values(array_map(intval(...), (array) $data['tag_ids']));
                app(MediaTags::class)->detach($records, $ids);
                self::audit('bulk_untagged', 'Media tags removed', $records, ['tag_ids' => $ids]);
                self::done();
            });
    }

    /**
     * What the confirmation says before files go to the bin: how many of the selected ones are in use and stay (ICR-46).
     *
     * @param  Collection<int, Media>  $records
     */
    private static function trashDescription(Collection $records): string
    {
        $inUse = $records->filter(static fn (Media $media): bool => app(MediaUsage::class)->count($media) > 0);
        $uses = $inUse->sum(static fn (Media $media): int => app(MediaUsage::class)->count($media));

        return $inUse->isEmpty()
            ? (string) __('media_library.trash_hint')
            : __('media_library.trash_hint').' '.trans_choice('media_admin.trash_in_use', $inUse->count(), ['count' => $inUse->count(), 'uses' => $uses]);
    }

    private static function trash(): BulkAction
    {
        return BulkAction::make('trash')->label(__('media_library.trash'))->color('danger')->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Delete'))
            ->modalDescription(static fn (Collection $records): string => self::trashDescription($records))
            ->action(static function (Collection $records): void {
                MediaGuard::require('Delete');
                $refused = 0;

                foreach ($records as $media) {
                    try {
                        app(MediaTrash::class)->trash($media);
                    } catch (MediaException) {
                        $refused++;
                    }
                }

                $refused === 0 ? self::done() : Notification::make()->warning()->title(trans_choice('media_library.trash_refused', $refused, ['count' => $refused]))->send();
            });
    }

    private static function restore(): BulkAction
    {
        return BulkAction::make('restore')->label(__('media_library.restore'))->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('Restore'))
            ->action(static function (Collection $records): void {
                MediaGuard::require('Restore');
                $records->each(static fn (Media $media) => app(MediaTrash::class)->restore($media));
                self::done();
            });
    }

    /**
     * A separate step from trashing, with its own confirmation (ICR-49). Files still in use are skipped and reported (ICR-50).
     */
    private static function deleteForever(): BulkAction
    {
        return BulkAction::make('deleteForever')->label(__('media_library.delete_forever'))->color('danger')->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => MediaGuard::can('ForceDelete'))
            ->modalHeading(__('media_library.delete_forever_heading'))->modalDescription(__('media_library.delete_forever_hint'))
            ->action(static function (Collection $records): void {
                MediaGuard::require('ForceDelete');
                $refused = 0;

                foreach ($records as $media) {
                    try {
                        app(MediaTrash::class)->deleteForever($media);
                    } catch (MediaException) {
                        $refused++;
                    }
                }

                $refused === 0 ? self::done() : Notification::make()->warning()->title(trans_choice('media_library.delete_refused', $refused, ['count' => $refused]))->send();
            });
    }

    private static function done(): void
    {
        Notification::make()->success()->title(__('media_library.done'))->send();
    }
}
