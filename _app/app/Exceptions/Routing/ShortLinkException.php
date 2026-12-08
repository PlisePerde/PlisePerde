<?php

declare(strict_types=1);

namespace App\Exceptions\Routing;

use RuntimeException;

/**
 * Why a short campaign link was refused; the message is already in the editor's language.
 */
final class ShortLinkException extends RuntimeException
{
    private function __construct(public readonly string $field, string $message)
    {
        parent::__construct($message);
    }

    public static function slug(string $message): self
    {
        return new self('slug', $message);
    }

    public static function target(string $message): self
    {
        return new self('target', $message);
    }
}
