<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * One result of the translation gate: an error or a surplus key fails the run, a warning is only reported.
 */
final readonly class LangFinding
{
    public const string ERROR = 'error';

    public const string EXTRA = 'extra';

    public const string WARNING = 'warning';

    /**
     * @param  array<string, string>  $context  what a reader needs to name the problem in their own words
     */
    private function __construct(public string $kind, public string $message, public ?string $source = null, public ?string $reason = null, public array $context = []) {}

    /**
     * @param  array<string, string>  $context
     */
    public static function error(string $message, ?string $source = null, ?string $reason = null, array $context = []): self
    {
        return new self(self::ERROR, $message, $source, $reason, $context);
    }

    /**
     * @param  array<string, string>  $context
     */
    public static function extra(string $message, array $context = []): self
    {
        return new self(self::EXTRA, $message, null, 'extra_key', $context);
    }

    public static function warning(string $message): self
    {
        return new self(self::WARNING, $message);
    }

    public function fails(): bool
    {
        return $this->kind !== self::WARNING;
    }
}
