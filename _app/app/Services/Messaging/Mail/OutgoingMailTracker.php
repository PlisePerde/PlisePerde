<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use Symfony\Component\Mime\Email;
use WeakMap;

/**
 * Remembers the context of each message between the sending event and the transport. The map is weak, so a long-running
 * worker keeps nothing of a message that is gone.
 */
final class OutgoingMailTracker
{
    /** @var WeakMap<Email, OutgoingMail> */
    private WeakMap $messages;

    private int $refusals = 0;

    public function __construct()
    {
        $this->messages = new WeakMap;
    }

    public function remember(Email $message, OutgoingMail $context): void
    {
        $this->messages[$message] = $context;
    }

    /**
     * A message that was held back for good (a repeat of one that already left is not counted).
     */
    public function countRefusal(): void
    {
        $this->refusals++;
    }

    public function refusals(): int
    {
        return $this->refusals;
    }

    public function find(Email $message): ?OutgoingMail
    {
        return $this->messages[$message] ?? null;
    }
}
