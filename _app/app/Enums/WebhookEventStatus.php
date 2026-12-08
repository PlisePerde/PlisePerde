<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * Handling state of a stored webhook (`webhook_events.status`, `payment_webhook_events.status`, SSY-05).
 */
enum WebhookEventStatus: string
{
    use ListsValues;

    case Received = 'received';
    case Processing = 'processing';
    case Processed = 'processed';
    case Failed = 'failed';
    case Ignored = 'ignored';
}
