<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsletterSubscribers\Pages;

use App\Filament\Resources\NewsletterSubscribers\ExportSubscribersAction;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListNewsletterSubscribers extends ListRecords
{
    #[\Override]
    protected static string $resource = NewsletterSubscriberResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [ExportSubscribersAction::make()];
    }

    /**
     * One tab per İYS state with its count (X-04).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make(__('order_ops.iys.all_tab'))];

        foreach (NewsletterSubscriberResource::SYNC_STATUSES as $status) {
            $only = static fn (Builder $query): Builder => $query->tap(static fn (Builder $rows) => $rows->getQuery()->where('consents.iys_sync_status', $status));
            $tabs[$status] = Tab::make(__('admin_lists.iys_statuses.'.$status))->modifyQueryUsing($only)
                ->badge(static fn (): int => $only(NewsletterSubscriberResource::getEloquentQuery())->count());
        }

        return $tabs;
    }
}
