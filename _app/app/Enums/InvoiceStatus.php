<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where an invoice request stands (`invoices.status`).
 */
enum InvoiceStatus: string
{
    case Pending = 'pending';
    case Issued = 'issued';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
