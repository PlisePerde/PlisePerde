<?php

declare(strict_types=1);

namespace App\Filament\Resources\NotFoundHits\Pages;

use App\Filament\Resources\NotFoundHits\NotFoundHitResource;
use Filament\Resources\Pages\ListRecords;

final class ListNotFoundHits extends ListRecords
{
    #[\Override]
    protected static string $resource = NotFoundHitResource::class;
}
