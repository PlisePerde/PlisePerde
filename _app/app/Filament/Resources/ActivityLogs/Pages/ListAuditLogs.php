<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\AuditLogExportAction;
use App\Filament\Resources\ActivityLogs\AuditLogResource;
use Filament\Actions\Action;
use Rmsramos\Activitylog\Resources\Activitylog\Pages\ListActivitylog;

final class ListAuditLogs extends ListActivitylog
{
    #[\Override]
    protected static string $resource = AuditLogResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [AuditLogExportAction::make($this)];
    }
}
