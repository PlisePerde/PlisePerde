<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Symfony\Component\Mime\Email;

/**
 * Writes the persistent key of a message ({@see MessageKey}) on the finished e-mail.
 */
final readonly class MessageKeyHeader
{
    public function __construct(private string $key) {}

    public function __invoke(Email $message): void
    {
        $message->getHeaders()->addTextHeader(MessageKey::HEADER, $this->key);
    }
}
