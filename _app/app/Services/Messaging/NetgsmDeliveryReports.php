<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Data\Messaging\SmsDeliveryReport;
use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Reads the delivery report call of Netgsm SMS API v3 (official OpenAPI of netgsm/skills, `ReportWebhookPayload`): the body is
 * `{"numbers": [{jobid, number, status, operator, msglen, deliveredDate, errorCode, referansID}]}`, one entry per finished
 * message; pending messages are never sent. `status` 1 is delivered, every other code is a final failure. `deliveredDate` is
 * `yyyy-MM-dd HH:mm:ss` in Turkey time and empty when there is no date. Netgsm signs nothing: it repeats the one header line
 * given at registration, so the shared secret in that header is what proves the sender.
 */
final readonly class NetgsmDeliveryReports
{
    private const int STATUS_DELIVERED = 1;

    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(private MessagingSettings $settings) {}

    /**
     * @return list<SmsDeliveryReport>|null null when the secret does not match or the body is not a report call
     */
    public function parse(string $rawBody, string $secret): ?array
    {
        $expected = (string) $this->settings->netgsm_webhook_secret;

        if ($expected === '' || ! hash_equals($expected, $secret)) {
            return null;
        }

        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! is_array($data['numbers'] ?? null)) {
            return null;
        }

        $reports = [];

        foreach ($data['numbers'] as $entry) {
            if (! is_array($entry) || ! is_string($entry['jobid'] ?? null) || $entry['jobid'] === '' || ! is_int($entry['status'] ?? null)) {
                return null;
            }

            $status = $entry['status'] === self::STATUS_DELIVERED ? 'delivered' : 'failed';
            // The event key carries no phone number: a job is one message to one recipient here.
            $reports[] = new SmsDeliveryReport('netgsm:'.$entry['jobid'].':'.$entry['status'], $entry['jobid'], $status, $this->occurredAt($entry['deliveredDate'] ?? null));
        }

        return $reports;
    }

    private function occurredAt(mixed $deliveredDate): CarbonImmutable
    {
        if (! is_string($deliveredDate) || $deliveredDate === '') {
            return CarbonImmutable::now('UTC');
        }

        try {
            $date = CarbonImmutable::createFromFormat(self::DATE_FORMAT, $deliveredDate, (string) config('messaging.netgsm.report_timezone'));
        } catch (Throwable) {
            $date = null;
        }

        return $date instanceof CarbonImmutable ? $date->utc() : CarbonImmutable::now('UTC');
    }
}
