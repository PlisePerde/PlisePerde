<?php

declare(strict_types=1);

namespace App\Exceptions\Localization;

use RuntimeException;

/**
 * A language cannot be switched on or off; nothing was written.
 */
final class LocaleActivationException extends RuntimeException
{
    /**
     * @param  list<string>  $problems
     */
    private function __construct(public readonly string $reason, public readonly array $problems = [])
    {
        parent::__construct($reason.($problems === [] ? '' : ': '.implode(' ', $problems)));
    }

    /**
     * @param  list<string>  $problems
     */
    public static function notReady(array $problems): self
    {
        return new self('not_ready', $problems);
    }

    public static function defaultLanguage(): self
    {
        return new self('default_language');
    }
}
