<?php

declare(strict_types=1);

namespace App\Filament\Resources\DealerApplications\Pages;

use App\Filament\Resources\DealerApplications\DealerApplicationResource;
use App\Models\DealerApplication;
use App\Services\Audit\AuditLogger;
use Filament\Resources\Pages\ViewRecord;

/**
 * Opening an application shows personal data, so each opening is audited after the authorization check (KVG-26).
 */
final class ViewDealerApplication extends ViewRecord
{
    #[\Override]
    protected static string $resource = DealerApplicationResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $application = $this->getRecord();
        assert($application instanceof DealerApplication);
        app(AuditLogger::class)->record('dealers', 'viewed', 'Dealer application opened', ['application' => $application->public_id], $application);
    }

    protected function getHeaderActions(): array
    {
        return DealerApplicationResource::actions();
    }
}
