<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A service request moved on (IAD-69). Transactional.
 */
final class ServiceRequestStatusMail extends CustomerNoticeMail
{
    protected function textGroup(): string
    {
        return 'service_request_status';
    }
}
