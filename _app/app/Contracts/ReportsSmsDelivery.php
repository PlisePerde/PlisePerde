<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Messaging\SmsDeliveryReport;

/**
 * An SMS driver whose carrier pushes delivery reports (DLR) to us.
 */
interface ReportsSmsDelivery extends SmsProvider
{
    /**
     * Verifies the signature on the raw body and reads the reports it carries (a carrier may send several in one call); null
     * when the signature is invalid or the body unreadable.
     *
     * @return list<SmsDeliveryReport>|null
     */
    public function parseDeliveryReports(string $rawBody, string $signature): ?array;
}
