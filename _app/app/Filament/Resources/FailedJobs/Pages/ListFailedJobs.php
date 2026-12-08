<?php

declare(strict_types=1);

namespace App\Filament\Resources\FailedJobs\Pages;

use App\Filament\Resources\FailedJobs\FailedJobResource;
use Filament\Resources\Pages\ListRecords;

final class ListFailedJobs extends ListRecords
{
    #[\Override]
    protected static string $resource = FailedJobResource::class;
}
