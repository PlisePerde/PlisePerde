<?php

declare(strict_types=1);

namespace App\Exceptions\Routing;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class RedirectLoopException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'redirect';

    public static function between(string $source, string $target): self
    {
        return self::because('loop', "A redirect from {$source} to {$target} would create a loop.", ['source' => $source, 'target' => $target]);
    }
}
