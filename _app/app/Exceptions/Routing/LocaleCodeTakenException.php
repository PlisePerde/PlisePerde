<?php

declare(strict_types=1);

namespace App\Exceptions\Routing;

use RuntimeException;

/**
 * A language cannot be switched on while a content address equals its code: "/ar/" would stop being that content.
 */
final class LocaleCodeTakenException extends RuntimeException
{
    /**
     * @param  list<string>  $holders  "type: title" of every record holding the code as its slug
     */
    public function __construct(public readonly string $languageCode, public readonly array $holders)
    {
        parent::__construct("The language \"{$languageCode}\" cannot be activated: its code is the address of ".implode(', ', $holders).'. Change those slugs first.');
    }
}
