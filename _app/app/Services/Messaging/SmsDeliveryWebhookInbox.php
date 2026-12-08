<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\ReportsSmsDelivery;
use App\Data\Messaging\SmsDeliveryReport;
use App\Services\Webhooks\WebhookInbox;
use Illuminate\Support\Facades\DB;

/**
 * Receives SMS delivery reports: the driver verifies the signature on the raw body, the report is stored in the webhook inbox
 * (Q-24) and applied once to the `message_logs` row with the carrier's message id. A report for an unknown message is kept as
 * ignored; a repeated one changes nothing. A final status is never overwritten by a late, earlier one.
 */
final readonly class SmsDeliveryWebhookInbox
{
    private const array FINAL_STATUSES = ['delivered', 'failed', 'bounced'];

    public function __construct(private WebhookInbox $inbox) {}

    /**
     * @return bool false when the signature is invalid or the body unreadable; nothing was stored
     */
    public function receive(ReportsSmsDelivery $carrier, string $rawBody, string $signature): bool
    {
        $reports = $carrier->parseDeliveryReports($rawBody, $signature);

        if ($reports === null) {
            return false;
        }

        foreach ($reports as $report) {
            $this->apply($carrier, $report);
        }

        return true;
    }

    private function apply(ReportsSmsDelivery $carrier, SmsDeliveryReport $report): void
    {
        $id = $this->inbox->store('sms_'.$carrier->code(), 'delivery', $report->eventKey, 'sms.delivery_report', $report->messageId, [
            'message_id' => $report->messageId, 'status' => $report->status, 'occurred_at' => $report->occurredAt->toIso8601String(),
        ], $report->occurredAt);

        if ($id === null) {
            return;
        }

        $this->inbox->guard($id, function () use ($carrier, $report, $id): void {
            $applied = DB::table('message_logs')
                ->where('provider', $carrier->code())->where('provider_message_id', $report->messageId)
                ->whereNotIn('status', self::FINAL_STATUSES)
                ->update(['status' => $report->status, 'delivered_at' => $report->status === 'delivered' ? $report->occurredAt : null]);

            $applied === 1 ? $this->inbox->markProcessed($id) : $this->inbox->markIgnored($id);
        });
    }
}
