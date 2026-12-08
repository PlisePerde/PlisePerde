<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Messaging\SmsResult;

/**
 * One SMS carrier. Drivers are called outside database transactions; the reference ties a send to our own record so a retry
 * after a lost answer can be checked in the carrier's report instead of sent twice.
 */
interface SmsProvider
{
    public function code(): string;

    /**
     * @param  string  $recipient  E.164 number such as +905550000000
     */
    public function send(string $recipient, string $text, string $reference): SmsResult;

    /**
     * Remaining SMS credit as a count of messages (never an amount of money, so it has no currency); null when the carrier cannot say.
     */
    public function balance(): ?int;
}
