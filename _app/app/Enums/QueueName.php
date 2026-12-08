<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The named queues, in the order the worker drains them (KUY-14, `ops.queue_worker.queues`): payments and reservations
 * never wait behind messages, and messages never behind images, feeds or reports.
 */
enum QueueName: string
{
    case Critical = 'critical';
    case Default = 'default';
    case Notifications = 'notifications';
    case Media = 'media';
    case Low = 'low';
}
