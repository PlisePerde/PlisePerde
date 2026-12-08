<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles;

use App\Filament\Resources\MediaFiles\Pages\ListMediaFiles;
use App\Services\Media\MediaFolders;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;

/**
 * The folders of the open place above the file list, with the way back (spec 068).
 */
final class MediaFolderBrowser
{
    public static function section(): Section
    {
        return Section::make(__('media_library.folders'))->compact()
            ->description(static fn (ListMediaFiles $livewire): string => app(MediaFolders::class)->path($livewire->folderId) ?? (string) __('media_library.root'))
            ->schema(static fn (ListMediaFiles $livewire): array => [Actions::make([...self::wayBack($livewire->folderId), ...self::folders($livewire->folderId)])->key('folders')]);
    }

    /**
     * @return list<Action>
     */
    private static function wayBack(?int $open): array
    {
        if ($open === null) {
            return [];
        }

        $folders = app(MediaFolders::class);
        $trail = [Action::make('openRoot')->label(__('media_library.root'))->icon(Heroicon::OutlinedHome)->link()
            ->authorize(static fn (): bool => MediaFileResource::canViewAny())->action(static fn (ListMediaFiles $livewire) => $livewire->openFolder(null))];

        foreach ($folders->ancestors($open) as $id => $name) {
            $trail[] = self::open($id, $name)->icon(Heroicon::OutlinedChevronRight)->link();
        }

        return $trail;
    }

    /**
     * @return list<Action>
     */
    private static function folders(?int $open): array
    {
        $buttons = [];

        foreach (app(MediaFolders::class)->children($open) as $folder) {
            $buttons[] = self::open($folder['id'], $folder['name'])->icon(Heroicon::OutlinedFolder)->color('gray')->outlined()->size(Size::Large)->badge((string) $folder['files']);
        }

        return $buttons;
    }

    private static function open(int $id, string $name): Action
    {
        return Action::make('openFolder'.$id)->label($name)->authorize(static fn (): bool => MediaFileResource::canViewAny())->action(static fn (ListMediaFiles $livewire) => $livewire->openFolder($id));
    }
}
