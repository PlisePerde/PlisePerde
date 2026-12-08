<?php

declare(strict_types=1);

namespace App\Exceptions\Identity;

use RuntimeException;

final class OtpThrottledException extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Too many one-time codes were requested.');
    }
}
