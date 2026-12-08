<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Concerns\AuditsPageView;
use App\Filament\Concerns\ReloadsRecordAfterAction;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use Filament\Resources\Pages\ViewRecord;

final class ViewServiceRequest extends ViewRecord
{
    use AuditsPageView;
    use ReloadsRecordAfterAction;

    #[\Override]
    protected static string $resource = ServiceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return ServiceRequestResource::headerGroups();
    }

    protected function auditLogName(): string
    {
        return 'service_requests';
    }
}
