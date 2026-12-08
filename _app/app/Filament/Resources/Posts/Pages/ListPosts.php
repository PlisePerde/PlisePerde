<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\Posts\Actions\AuthorProfileAction;
use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListPosts extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make(), AuthorProfileAction::make()];
    }

    /**
     * Everything, and what waits for its day, the nearest first (BV-04).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('order_ops.content.tab_all')),
            'planned' => Tab::make(__('order_ops.content.tab_planned'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->tap(static fn (Builder $posts) => $posts->getQuery()->where('posts.publish_at', '>', now())->reorder('posts.publish_at'))),
        ];
    }
}
