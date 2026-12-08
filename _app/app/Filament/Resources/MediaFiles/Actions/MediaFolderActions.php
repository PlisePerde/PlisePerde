<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Exceptions\Media\MediaException;
use App\Filament\Resources\MediaFiles\Pages\ListMediaFiles;
use App\Models\MediaFolder;
use App\Services\Media\MediaFolders;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Header actions that manage the virtual folder tree (ICR-42). Each action asks for its own permission, like the file actions
 * do: creating a folder needs Create, renaming or moving one needs Update, deleting one needs Delete. The tree rules
 * (no cycle, no duplicate name, delete only when empty) are enforced by MediaFolders.
 */
final class MediaFolderActions
{
    /**
     * @return list<ActionGroup>
     */
    public static function all(): array
    {
        return [ActionGroup::make([self::create(), self::edit(), self::delete()])->label(__('media_library.folders'))->icon(Heroicon::OutlinedFolder)->button()->visible(static fn (): bool => MediaGuard::can('Create') || MediaGuard::can('Update') || MediaGuard::can('Delete'))];
    }

    /**
     * The folder name: at most as long as the column, and without markup characters (it is printed in pickers and paths).
     */
    private static function nameField(): TextInput
    {
        return TextInput::make('name')->label(__('media_library.folder_name'))->required()->maxLength(100)->helperText(__('media_library.folder_name_hint'))
            ->regex('/\A[^<>]*\z/u')->validationMessages(['regex' => __('media_library.folder_name_chars')]);
    }

    private static function create(): Action
    {
        return Action::make('createFolder')->label(__('media_library.folder_create'))->visible(static fn (): bool => MediaGuard::can('Create'))
            ->fillForm(static fn (ListMediaFiles $livewire): array => ['parent_id' => $livewire->folderId])
            ->schema([
                self::nameField(),
                self::parentSelect(),
            ])
            ->action(static fn (array $data) => self::run('Create', static fn () => app(MediaFolders::class)->create((string) $data['name'], self::folder($data['parent_id'] ?? null))));
    }

    private static function edit(): Action
    {
        return Action::make('editFolder')->label(__('media_library.folder_edit'))->visible(static fn (): bool => MediaGuard::can('Update'))
            ->fillForm(static function (ListMediaFiles $livewire): array {
                $open = $livewire->folderId === null ? null : MediaFolder::query()->find($livewire->folderId);

                return $open instanceof MediaFolder ? ['folder_id' => $open->id, 'name' => $open->name, 'parent_id' => $open->parent_id] : [];
            })
            ->schema([
                self::folderSelect('folder_id', true),
                self::nameField(),
                self::parentSelect()->helperText(__('media_library.folder_parent_hint')),
            ])
            ->action(static fn (array $data) => self::run('Update', static function () use ($data): void {
                $folder = MediaFolder::query()->findOrFail((int) $data['folder_id']);
                app(MediaFolders::class)->renameAndMove($folder, (string) $data['name'], self::folder($data['parent_id'] ?? null));
            }));
    }

    private static function delete(): Action
    {
        return Action::make('deleteFolder')->label(__('media_library.folder_delete'))->color('danger')->requiresConfirmation()->modalDescription(__('media_library.folder_delete_hint'))->visible(static fn (): bool => MediaGuard::can('Delete'))
            ->schema([self::folderSelect('folder_id', true)])
            ->action(static fn (array $data) => self::run('Delete', static fn () => app(MediaFolders::class)->delete(MediaFolder::query()->findOrFail((int) $data['folder_id']))));
    }

    private static function folderSelect(string $name, bool $required): Select
    {
        return Select::make($name)->label(__('media_library.folder'))->required($required)->searchable()->options(static fn (): array => app(MediaFolders::class)->options());
    }

    private static function parentSelect(): Select
    {
        return Select::make('parent_id')->label(__('media_library.folder_parent'))->searchable()->options(static fn (): array => app(MediaFolders::class)->options());
    }

    private static function folder(mixed $id): ?MediaFolder
    {
        return $id === null || $id === '' ? null : MediaFolder::query()->findOrFail((int) $id);
    }

    private static function run(string $ability, callable $change): void
    {
        MediaGuard::require($ability);

        try {
            $change();
        } catch (MediaException $exception) {
            MediaGuard::refused($exception);

            return;
        }

        Notification::make()->success()->title(__('media_library.done'))->send();
    }
}
