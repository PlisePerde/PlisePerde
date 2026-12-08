<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Pages;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\HasSavedViews;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

final class ListProducts extends ListRecords
{
    #[\Override]
    protected static string $resource = ProductResource::class;

    use HasSavedViews;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make(__('order_ops.moderation.all'))];

        foreach (PublicationStatus::cases() as $status) {
            $tabs[$status->value] = Tab::make($status->getLabel())
                ->modifyQueryUsing(static function (Builder $query) use ($status): Builder {
                    $query->getQuery()->where('products.status', $status->value);

                    return $query;
                });
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make(), $this->savedViewActions()];
    }
}
