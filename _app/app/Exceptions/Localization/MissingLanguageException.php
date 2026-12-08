<?php

declare(strict_types=1);

namespace App\Exceptions\Localization;

use RuntimeException;

/**
 * A document cannot be produced in the requested language because interface texts are missing (DIL-13).
 */
final class MissingLanguageException extends RuntimeException
{
    /**
     * @param  list<string>  $keys
     */
    public function __construct(public readonly string $locale, public readonly array $keys)
    {
        parent::__construct('Missing '.$locale.' texts: '.implode(', ', $keys));
    }
}
