<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Data\Messaging\EmailFeedbackEvent;
use App\Enums\MessageLogStatus;
use App\Services\Identity\EmailKey;
use App\Services\Webhooks\WebhookInbox;
use App\Settings\MessagingSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Receives the mail service's bounce and complaint notifications (BLD-33, BLD-34). The body is a provider-neutral JSON
 * document `{"events":[{"id","type","email","occurred_at","message_id"?}]}` signed with HMAC-SHA256 over the raw body; a
 * provider's own format is translated to it in front of this endpoint. A hard bounce or complaint puts the address on the
 * permanent suppression list once; a repeated event changes nothing.
 */
final readonly class EmailFeedbackWebhook
{
    public const string SOURCE = 'email_feedback';

    private const string COMPLAINT_SOURCE = 'complaint';

    private const array TYPES = ['hard_bounce', 'complaint'];

    public function __construct(private MessagingSettings $settings, private WebhookInbox $inbox, private ConsentLedger $ledger) {}

    /**
     * @return bool false when no secret is configured, the signature is wrong or the body unreadable; nothing was stored
     */
    public function receive(string $rawBody, string $signature): bool
    {
        $events = $this->parse($rawBody, $signature);

        if ($events === null) {
            return false;
        }

        foreach ($events as $event) {
            $this->apply($event);
        }

        return true;
    }

    /**
     * @return list<EmailFeedbackEvent>|null
     */
    private function parse(string $rawBody, string $signature): ?array
    {
        if (! WebhookSignature::accepts($rawBody, $signature, $this->settings->email_webhook_secret, $this->settings->email_webhook_secret_previous)) {
            return null;
        }

        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! is_array($data['events'] ?? null)) {
            return null;
        }

        $events = [];

        foreach ($data['events'] as $row) {
            if (! is_array($row) || ! isset($row['id'], $row['type'], $row['email'], $row['occurred_at']) || ! in_array($row['type'], self::TYPES, true)) {
                return null;
            }

            try {
                $occurredAt = CarbonImmutable::parse((string) $row['occurred_at'])->utc();
            } catch (Throwable) {
                return null;
            }

            $events[] = new EmailFeedbackEvent((string) $row['id'], (string) $row['type'], (string) $row['email'], isset($row['message_id']) ? (string) $row['message_id'] : null, $occurredAt);
        }

        return $events;
    }

    private function apply(EmailFeedbackEvent $event): void
    {
        $id = $this->inbox->store(self::SOURCE, 'feedback', $event->eventKey, 'email.'.$event->type, $event->messageId, [
            'type' => $event->type, 'occurred_at' => $event->occurredAt->toIso8601String(),
        ], $event->occurredAt);

        if ($id === null) {
            return;
        }

        $this->inbox->guard($id, function () use ($event, $id): void {
            $key = EmailKey::of($event->email);
            $added = DB::table('suppression_list')->insertOrIgnore(['channel' => 'email', 'address_key' => $key, 'reason' => $event->type, 'created_at' => now()]);

            if ($event->messageId !== null && $event->type === 'hard_bounce') {
                DB::table('message_logs')->where('channel', 'email')->where('provider_message_id', $event->messageId)->where('status', '!=', MessageLogStatus::Delivered->value)->update(['status' => MessageLogStatus::Bounced->value]);
            }

            if ($event->type === 'complaint') {
                $this->refuseMarketing($key);
            }

            $added === 1 ? $this->inbox->markProcessed($id) : $this->inbox->markIgnored($id);
        });
    }

    /**
     * A complaint is a refusal: a permission that was given is withdrawn in the ledger, which also reports it to the İYS
     * and ends the waiting messages (docs/08-legal/iys.md, spam complaint).
     */
    private function refuseMarketing(string $recipientKey): void
    {
        $latest = DB::table('consents')->where('recipient_key', $recipientKey)->where('channel', 'email')->where('purpose', 'marketing')
            ->orderByDesc('occurred_at')->orderByDesc('id')->first(['action', 'legal_document_version_id', 'user_id']);

        if ($latest !== null && $latest->action === 'granted') {
            $this->ledger->withdraw($recipientKey, 'email', (int) $latest->legal_document_version_id, self::COMPLAINT_SOURCE, $latest->user_id === null ? null : (int) $latest->user_id);
        }
    }
}
