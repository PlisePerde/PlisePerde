<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use App\Enums\MessageLogStatus;

/**
 * Why a message stays here. A null status writes nothing (a repeat of a message that already left).
 */
final readonly class MailRefusal
{
    public function __construct(public ?MessageLogStatus $status, public string $reason, public bool $tellStaff = false) {}
}
