<?php

declare(strict_types=1);

namespace App\Filament\Resources\Comparisons\Pages;

use App\Filament\Resources\Comparisons\ComparisonResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListComparisons extends ListRecords
{
    #[\Override]
    protected static string $resource = ComparisonResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
