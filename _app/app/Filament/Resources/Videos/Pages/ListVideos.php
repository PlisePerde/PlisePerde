<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Pages;

use App\Filament\Resources\InfoPages\VideosInfoPageResource;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListVideos extends ListRecords
{
    #[\Override]
    protected static string $resource = VideoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editPage')->label(__('video_admin.table.edit_page'))->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                ->url(static fn (): string => VideosInfoPageResource::getUrl('index'))
                ->visible(static fn (): bool => VideosInfoPageResource::page() instanceof Page && VideosInfoPageResource::canAccess()),
            CreateAction::make(),
        ];
    }
}
