<?php

declare(strict_types=1);

namespace App\Services\Cache;

use RuntimeException;

final class ReleaseOptimizerFailed extends RuntimeException
{
    public function __construct(string $command)
    {
        parent::__construct("The release cache step `{$command}` did not finish; every release cache was dropped (DPL-11, ADR-0818).");
    }
}
