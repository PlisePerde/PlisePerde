<?php

declare(strict_types=1);

namespace App\Exceptions\Social;

use RuntimeException;

/**
 * A social feed could not be read. The message never carries a credential; `expired` marks a token the provider refused.
 */
final class SocialFeedException extends RuntimeException
{
    private function __construct(string $message, public readonly bool $expired = false)
    {
        parent::__construct($message);
    }

    public static function unreachable(string $detail): self
    {
        return new self('The social feed could not be read: '.$detail);
    }

    public static function expired(): self
    {
        return new self('The social feed access token was refused.', true);
    }
}
