<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\IysProvider;
use App\Data\Messaging\IysChange;
use App\Data\Messaging\IysChanges;
use App\Data\Messaging\IysResult;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * In-memory İYS for local work and tests: nothing leaves the machine (TDA-07, TST-07).
 */
final class FakeIysProvider implements IysProvider
{
    /** @var list<array{recipient: string, channel: string, action: string, reference: string}> */
    public array $sent = [];

    /** @var list<IysChange> changes waiting to be pulled */
    public array $inbox = [];

    /** @var 'ok'|'retryable'|'final' */
    public string $mode = 'ok';

    public function code(): string
    {
        return 'fake';
    }

    public function send(string $recipientKey, string $channel, string $action, DateTimeInterface $occurredAt, string $reference): IysResult
    {
        if ($this->mode === 'retryable') {
            return new IysResult(false, null, 'IYS_UNAVAILABLE', true);
        }

        if ($this->mode === 'final') {
            return new IysResult(false, null, 'IYS_BRAND_UNKNOWN');
        }

        $this->sent[] = ['recipient' => $recipientKey, 'channel' => $channel, 'action' => $action, 'reference' => $reference];

        return new IysResult(true, 'iys-'.count($this->sent));
    }

    public function changes(?string $cursor): IysChanges
    {
        return new IysChanges($this->inbox, 'cursor-'.count($this->inbox));
    }

    public function queue(string $recipientKey, string $channel, string $action, string $reference): void
    {
        $this->inbox[] = new IysChange($recipientKey, $channel, $action, new DateTimeImmutable, $reference);
    }
}
