<?php

declare(strict_types=1);

namespace App\Exceptions\Messaging;

use RuntimeException;

/**
 * A message text cannot be made safely, so nothing is sent (OTM-08, OTM-09). The code names the reason for the message log.
 */
final class BrokenTemplateException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function unknownTemplate(string $key): self
    {
        return new self('Unknown template '.$key, 'unknown_template');
    }

    public static function missingLanguage(string $key, string $locale): self
    {
        return new self('Template '.$key.' has no '.$locale.' version', 'missing_language');
    }

    public static function undefinedVariable(string $key, string $name): self
    {
        return new self('Template '.$key.' needs the variable '.$name, 'undefined_variable');
    }

    public static function brokenText(string $key, string $problem): self
    {
        return new self('Template '.$key.' is broken: '.$problem, $problem);
    }
}
