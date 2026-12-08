<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Concerns\AuditsPageView;
use App\Filament\Resources\ActivityLogs\AuditLogResource;
use Rmsramos\Activitylog\Resources\Activitylog\Pages\ViewActivitylog;

final class ViewAuditLog extends ViewActivitylog
{
    use AuditsPageView;

    #[\Override]
    protected static string $resource = AuditLogResource::class;

    /**
     * The plugin's page hard-codes its own resource (slug `activitylogs`), whose route does not exist here (F-04b).
     */
    public static function getResource(): string
    {
        return AuditLogResource::class;
    }

    protected function auditLogName(): string
    {
        return 'audit_log';
    }
}
