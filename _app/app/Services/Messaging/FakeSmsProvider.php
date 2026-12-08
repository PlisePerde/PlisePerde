<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\ReportsSmsDelivery;
use App\Data\Messaging\SmsDeliveryReport;
use App\Data\Messaging\SmsResult;
use Carbon\CarbonImmutable;

/**
 * In-memory SMS carrier for local work and tests: nothing leaves the machine (TDA-07, TST-07).
 */
final class FakeSmsProvider implements ReportsSmsDelivery
{
    private const array REPORT_STATUSES = ['delivered', 'failed', 'bounced'];

    /** @var list<array{recipient: string, text: string, reference: string}> */
    public array $sent = [];

    public bool $rejects = false;

    /** The carrier is down: a temporary failure the caller may try again. */
    public bool $unavailable = false;

    public ?int $credit = 100;

    public function code(): string
    {
        return 'fake';
    }

    public function send(string $recipient, string $text, string $reference): SmsResult
    {
        if ($this->unavailable) {
            return new SmsResult(false, null, 'UNAVAILABLE', true);
        }

        if ($this->rejects) {
            return new SmsResult(false, null, 'INVALID_RECIPIENT');
        }

        $this->sent[] = ['recipient' => $recipient, 'text' => $text, 'reference' => $reference];

        return new SmsResult(true, 'fake-'.count($this->sent));
    }

    public function balance(): ?int
    {
        return $this->credit;
    }

    public function parseDeliveryReports(string $rawBody, string $signature): ?array
    {
        if (! hash_equals($this->sign($rawBody), $signature)) {
            return null;
        }

        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! isset($data['event_id'], $data['message_id'], $data['status'], $data['occurred_at']) || ! in_array($data['status'], self::REPORT_STATUSES, true)) {
            return null;
        }

        return [new SmsDeliveryReport((string) $data['event_id'], (string) $data['message_id'], (string) $data['status'], CarbonImmutable::parse((string) $data['occurred_at'])->utc())];
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, config()->string('app.key'));
    }
}
