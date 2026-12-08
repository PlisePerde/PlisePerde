<?php

declare(strict_types=1);

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * A settings save was refused because a changed value breaks the rule of its field (AYR-09). Nothing of the group is stored.
 */
final class InvalidSettingValueException extends InvalidArgumentException
{
    /**
     * @param  list<string>  $keys  "group.name" of the refused values; the values themselves never travel in the message
     */
    public function __construct(public readonly array $keys)
    {
        parent::__construct('Invalid setting values: '.implode(', ', $keys));
    }
}
