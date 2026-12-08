<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Symfony\Component\Mime\Email;

/**
 * Tells the send log which order a message belongs to. The header never leaves the shop: the sending gate reads it and
 * takes it off the message.
 */
final readonly class OrderReferenceHeader
{
    public const string NAME = 'X-Order-Reference';

    public function __construct(private string $orderPublicId) {}

    public function __invoke(Email $message): void
    {
        $message->getHeaders()->addTextHeader(self::NAME, $this->orderPublicId);
    }

    /**
     * Reads the reference and removes it from the message.
     */
    public static function take(Email $message): ?string
    {
        $value = $message->getHeaders()->get(self::NAME)?->getBodyAsString();
        $message->getHeaders()->remove(self::NAME);

        return $value === null || $value === '' ? null : $value;
    }
}
