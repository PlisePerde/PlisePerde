<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Messaging\PushMessage;
use App\Data\Messaging\PushResult;
use App\Models\AppDevice;

/**
 * One push service (Apple's APNs, Google's FCM; ADR-0800). Called outside database transactions; the reference ties a send to
 * our own record.
 */
interface PushProvider
{
    public function code(): string;

    public function send(AppDevice $device, PushMessage $message, string $reference): PushResult;
}
