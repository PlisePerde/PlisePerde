<?php

declare(strict_types=1);

namespace App\Filament\Resources\Appointments\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use App\Services\Audit\AuditLogger;
use Filament\Resources\Pages\ViewRecord;

/**
 * Opening an appointment shows personal data, so each opening is audited after the authorization check (KVG-26).
 */
final class ViewAppointment extends ViewRecord
{
    #[\Override]
    protected static string $resource = AppointmentResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $appointment = $this->getRecord();
        assert($appointment instanceof Appointment);
        app(AuditLogger::class)->record('appointments', 'viewed', 'Appointment opened', ['appointment' => $appointment->public_id], $appointment);
    }

    protected function getHeaderActions(): array
    {
        return AppointmentResource::actions();
    }
}
