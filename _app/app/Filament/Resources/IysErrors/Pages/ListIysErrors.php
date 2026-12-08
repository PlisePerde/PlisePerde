<?php

declare(strict_types=1);

namespace App\Filament\Resources\IysErrors\Pages;

use App\Filament\Resources\IysErrors\IysErrorResource;
use App\Services\Messaging\IysBacklog;
use Filament\Resources\Pages\ListRecords;

final class ListIysErrors extends ListRecords
{
    #[\Override]
    protected static string $resource = IysErrorResource::class;

    public function getSubheading(): string
    {
        return app(IysBacklog::class)->summary();
    }
}
