<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger;

/**
 * Channel "tap": attaches the masking processor to every handler of the channel.
 */
final class ApplyLogMasking
{
    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(new MaskSensitiveLogData);
    }
}
