<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\WhatsAppProvider;
use App\Data\Messaging\WhatsAppInboundReply;
use App\Data\Messaging\WhatsAppStatusReport;
use App\Data\Messaging\WhatsAppTemplateStatus;
use App\Data\Messaging\WhatsAppWebhookBatch;
use App\Services\Webhooks\WebhookInbox;
use Illuminate\Support\Facades\DB;

/**
 * Receives the signed WhatsApp webhook: every verified event is stored in the webhook inbox (Q-24) before the endpoint answers,
 * then applied once. A message status only moves forward (sent, delivered, opened); a failed one is final, and a late `failed` never
 * overwrites a delivered or opened message; a template approval change updates the approval table (BLD-09). Events for unknown messages are kept as ignored.
 */
final readonly class WhatsAppWebhookInbox
{
    private const string SOURCE = 'whatsapp';

    /** @var array<string, int> */
    private const array RANK = ['queued' => 0, 'sent' => 1, 'delivered' => 2, 'opened' => 3];

    public function __construct(private WebhookInbox $inbox, private WhatsAppTemplateApprovals $approvals, private WhatsAppOptOut $optOut) {}

    /**
     * @return bool false when the signature is invalid or the body unreadable; nothing was stored
     */
    public function receive(WhatsAppProvider $provider, string $rawBody, string $signature): bool
    {
        $batch = $provider->parseWebhook($rawBody, $signature);

        if (! $batch instanceof WhatsAppWebhookBatch) {
            return false;
        }

        foreach ($batch->statuses as $report) {
            $this->applyStatus($provider->code(), $report);
        }

        foreach ($batch->templates as $template) {
            $this->applyTemplate($template);
        }

        foreach ($batch->replies as $reply) {
            $this->applyReply($reply);
        }

        return true;
    }

    private function applyReply(WhatsAppInboundReply $reply): void
    {
        // Neither the number nor the text is stored in the inbox: the consent row the answer leads to is the record.
        $id = $this->inbox->store(self::SOURCE, 'reply', $reply->messageId, 'whatsapp.reply', $reply->messageId, []);

        if ($id === null) {
            return;
        }

        $this->inbox->guard($id, fn () => $this->optOut->handle($reply) ? $this->inbox->markProcessed($id) : $this->inbox->markIgnored($id));
    }

    private function applyStatus(string $providerCode, WhatsAppStatusReport $report): void
    {
        $id = $this->inbox->store(self::SOURCE, 'status', $report->eventKey, 'whatsapp.message_status', $report->messageId, [
            'message_id' => $report->messageId, 'status' => $report->status, 'error_code' => $report->errorCode, 'occurred_at' => $report->occurredAt->toIso8601String(),
        ], $report->occurredAt);

        if ($id === null) {
            return;
        }

        $this->inbox->guard($id, function () use ($providerCode, $report, $id): void {
            $log = DB::table('message_logs')->where('provider', $providerCode)->where('provider_message_id', $report->messageId)->first(['id', 'status']);
            $moves = $log !== null && $log->status !== 'failed' && $this->advances((string) $log->status, $report->status);

            if (! $moves) {
                $this->inbox->markIgnored($id);

                return;
            }

            DB::table('message_logs')->where('id', $log->id)->update([
                'status' => $report->status,
                'error_code' => $report->status === 'failed' ? $report->errorCode : null,
                'delivered_at' => $report->status === 'delivered' ? $report->occurredAt : DB::raw('delivered_at'),
            ]);
            $this->inbox->markProcessed($id);
        });
    }

    /**
     * Whether a report moves the message on: forward in the order sent, delivered, opened; `failed` only for a message that has not
     * been delivered yet (a delivered message did not fail, so a late `failed` is ignored).
     */
    private function advances(string $current, string $reported): bool
    {
        if ($reported === 'failed') {
            return (self::RANK[$current] ?? 0) < self::RANK['delivered'];
        }

        return (self::RANK[$reported] ?? 0) > (self::RANK[$current] ?? 0);
    }

    private function applyTemplate(WhatsAppTemplateStatus $template): void
    {
        $id = $this->inbox->store(self::SOURCE, 'template', hash('sha256', implode('|', [$template->name, $template->providerLanguage, $template->status, (string) $template->occurredAt?->getTimestamp()])), 'whatsapp.template_status', $template->name, [
            'name' => $template->name, 'language' => $template->providerLanguage, 'status' => $template->status, 'reason' => $template->reason,
        ], $template->occurredAt);

        if ($id === null) {
            return;
        }

        $this->inbox->guard($id, fn () => $this->approvals->apply([$template]) === 1 ? $this->inbox->markProcessed($id) : $this->inbox->markIgnored($id));
    }
}
