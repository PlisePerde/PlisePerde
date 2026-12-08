<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Pages;

use App\Filament\Concerns\HasSavedViews;
use App\Filament\Resources\ReturnRequests\ReturnListViews;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

final class ListReturnRequests extends ListRecords
{
    #[\Override]
    protected static string $resource = ReturnRequestResource::class;

    use HasSavedViews;

    protected function getHeaderActions(): array
    {
        return [$this->savedViewActions()];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return ReturnListViews::tabs();
    }
}
