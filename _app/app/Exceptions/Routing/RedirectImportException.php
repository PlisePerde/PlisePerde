<?php

declare(strict_types=1);

namespace App\Exceptions\Routing;

use RuntimeException;

/**
 * Lines of a pasted redirect list that cannot be written; nothing of the list is saved.
 */
final class RedirectImportException extends RuntimeException
{
    /**
     * @param  array<int, string>  $lines  line number => reason code
     */
    public function __construct(public readonly array $lines)
    {
        parent::__construct('redirect import refused');
    }
}
