<?php

declare(strict_types=1);

namespace App\Filament\Resources\MessageLogs\Pages;

use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Resources\MessageLogs\MessageLogStats;
use Filament\Resources\Pages\ListRecords;

final class ListMessageLogs extends ListRecords
{
    #[\Override]
    protected static string $resource = MessageLogResource::class;

    protected function getHeaderWidgets(): array
    {
        return [MessageLogStats::class];
    }
}
