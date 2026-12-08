<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Messaging\IysChanges;
use App\Data\Messaging\IysResult;
use DateTimeInterface;

/**
 * The İYS (İleti Yönetim Sistemi) as seen by the shop: events go out one by one, changes the recipient made there come in
 * as a list after a cursor (IYS-12, IYS-13). Drivers are called outside database transactions.
 */
interface IysProvider
{
    public function code(): string;

    /**
     * @param  string  $recipientKey  E.164 number or canonical e-mail address
     * @param  string  $channel  `email` or `sms`
     * @param  string  $action  `granted` or `withdrawn`
     * @param  string  $reference  our own stable reference of the event, so a retry after a lost answer is recognised
     */
    public function send(string $recipientKey, string $channel, string $action, DateTimeInterface $occurredAt, string $reference): IysResult;

    public function changes(?string $cursor): IysChanges;
}
