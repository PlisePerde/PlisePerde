<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Resources\ServiceRequests\ServiceRequestQueues;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListServiceRequests extends ListRecords
{
    #[\Override]
    protected static string $resource = ServiceRequestResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            ServiceRequestQueues::OPEN => Tab::make(__('order_ops.service.open'))->modifyQueryUsing(static fn (Builder $query): Builder => ServiceRequestQueues::open($query)),
            'all' => Tab::make(__('order_ops.service_reply.all')),
            ServiceRequestQueues::AWAITING_REPLY => Tab::make(__('order_ops.service_reply.waiting'))->modifyQueryUsing(static fn (Builder $query): Builder => ServiceRequestQueues::awaitingReply($query)),
            ServiceRequestQueues::ATTENTION => Tab::make(__('order_ops.service_reply.attention'))->modifyQueryUsing(static fn (Builder $query): Builder => ServiceRequestQueues::attention($query)),
        ];
    }
}
