<?php

declare(strict_types=1);

namespace App\Exceptions\Catalog;

use RuntimeException;

/**
 * A compatibility rule that may not be saved; `field` is the form field the editor has to correct.
 */
final class OptionRuleRefused extends RuntimeException
{
    private function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function onField(string $field, string $message): self
    {
        return new self($field, $message);
    }
}
