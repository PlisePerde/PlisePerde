<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Enums\WebhookEventStatus;
use App\Services\Webhooks\WebhookInbox;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A delivery report that arrived before the record of its message waits in the inbox and is applied as soon as the record
 * with the same carrier message id is written (docs/03-domain/notifications.md, edge cases).
 */
final readonly class EarlyDeliveryReports
{
    public function __construct(private WebhookInbox $inbox) {}

    public function applyTo(string $provider, string $providerMessageId): void
    {
        $waiting = DB::table('webhook_events')->whereIn('source', ['sms_'.$provider, 'whatsapp'])->where('external_object_id', $providerMessageId)
            ->whereIn('event_type', ['sms.delivery_report', 'whatsapp.message_status'])->where('status', WebhookEventStatus::Ignored->value)
            ->orderBy('occurred_at')->orderBy('id')->get(['id', 'verified_payload']);

        foreach ($waiting as $event) {
            $report = json_decode((string) $event->verified_payload, true, 8, JSON_THROW_ON_ERROR);
            $status = (string) ($report['status'] ?? '');
            $applied = DB::table('message_logs')->where('provider', $provider)->where('provider_message_id', $providerMessageId)
                ->whereIn('status', $status === 'opened' ? ['sent', 'delivered'] : ['queued', 'sent'])
                ->update(['status' => $status, 'delivered_at' => $status === 'delivered' ? Carbon::parse((string) $report['occurred_at']) : DB::raw('delivered_at')]);

            if ($applied === 1) {
                $this->inbox->markProcessed((int) $event->id);
            }
        }
    }
}
