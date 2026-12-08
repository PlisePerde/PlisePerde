<?php

declare(strict_types=1);

namespace App\Exceptions\Messaging;

use RuntimeException;

/**
 * The WhatsApp account details are not set: nothing can be sent or synced until they are.
 */
final class WhatsAppConfigurationException extends RuntimeException
{
    /**
     * @param  list<string>  $missing  setting names
     */
    public static function missing(array $missing): self
    {
        return new self('WhatsApp is not configured; missing settings: '.implode(', ', $missing).'.');
    }
}
