<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a service request stands (`service_requests.status`); ServiceRequestWorkflow owns the moves between them.
 */
enum ServiceRequestStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    case Submitted = 'submitted';
    case Triaged = 'triaged';
    case InfoRequested = 'info_requested';
    case RemoteResolved = 'remote_resolved';
    case AppointmentScheduled = 'appointment_scheduled';
    case PartShipped = 'part_shipped';
    case Resolved = 'resolved';
    case Declined = 'declined';
    case Closed = 'closed';

    /**
     * Values of the states that leave nothing for the member to do.
     *
     * @return list<string>
     */
    public static function finishedValues(): array
    {
        return [self::RemoteResolved->value, self::Resolved->value, self::Declined->value, self::Closed->value];
    }

    public static function labelGroup(): string
    {
        return 'customer.service.statuses';
    }
}
