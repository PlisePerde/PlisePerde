<?php

declare(strict_types=1);

namespace App\Filament\Resources\SuppressedAddresses\Pages;

use App\Filament\Resources\SuppressedAddresses\SuppressedAddressResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListSuppressedAddresses extends ListRecords
{
    #[\Override]
    protected static string $resource = SuppressedAddressResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
