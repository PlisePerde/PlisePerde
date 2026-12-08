<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Data\Messaging\WhatsAppInboundReply;
use App\Data\Messaging\WhatsAppStatusReport;
use App\Data\Messaging\WhatsAppTemplateStatus;
use App\Data\Messaging\WhatsAppWebhookBatch;
use Carbon\CarbonImmutable;

/**
 * Reads the body of a Meta webhook call whose signature is already verified: message statuses (`messages` field) and template
 * approval changes (`message_template_status_update` field). Events it does not know are left out.
 */
final readonly class WhatsAppWebhookParser
{
    private const int MAX_REPLY_LENGTH = 60;

    private const array MESSAGE_STATUSES = ['sent' => 'sent', 'delivered' => 'delivered', 'read' => 'opened', 'failed' => 'failed'];

    public function parse(string $rawBody): ?WhatsAppWebhookBatch
    {
        $data = json_decode($rawBody, true);

        if (! is_array($data) || ! is_array($data['entry'] ?? null)) {
            return null;
        }

        $statuses = [];
        $templates = [];
        $replies = [];

        foreach ($data['entry'] as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

                match ($change['field'] ?? null) {
                    'messages' => [array_push($statuses, ...$this->statuses($value)), array_push($replies, ...$this->replies($value))],
                    'message_template_status_update' => array_push($templates, ...$this->template($value, $entry['time'] ?? null)),
                    default => null,
                };
            }
        }

        return new WhatsAppWebhookBatch($statuses, $templates, $replies);
    }

    /**
     * @param  array<mixed>  $value
     * @return list<WhatsAppStatusReport>
     */
    private function statuses(array $value): array
    {
        $reports = [];

        foreach ((array) ($value['statuses'] ?? []) as $status) {
            $mapped = self::MESSAGE_STATUSES[(string) ($status['status'] ?? '')] ?? null;
            $id = (string) ($status['id'] ?? '');

            if ($mapped === null || $id === '') {
                continue;
            }

            $error = $status['errors'][0]['code'] ?? null;
            $reports[] = new WhatsAppStatusReport($id.':'.$status['status'], $id, $mapped, CarbonImmutable::createFromTimestampUTC((int) ($status['timestamp'] ?? time())), $error === null ? null : (string) $error);
        }

        return $reports;
    }

    /**
     * Only what can be an answer to a message of ours: a template button, an interactive button or typed text. Longer
     * texts are not opt-out words and are not kept.
     *
     * @param  array<mixed>  $value
     * @return list<WhatsAppInboundReply>
     */
    private function replies(array $value): array
    {
        $replies = [];

        foreach ((array) ($value['messages'] ?? []) as $message) {
            $text = $message['button']['text'] ?? $message['interactive']['button_reply']['title'] ?? $message['text']['body'] ?? null;
            $id = (string) ($message['id'] ?? '');
            $sender = (string) ($message['from'] ?? '');

            if (is_string($text) && $id !== '' && $sender !== '' && mb_strlen($text) <= self::MAX_REPLY_LENGTH) {
                $replies[] = new WhatsAppInboundReply($id, $sender, $text);
            }
        }

        return $replies;
    }

    /**
     * @param  array<mixed>  $value
     * @return list<WhatsAppTemplateStatus>
     */
    private function template(array $value, mixed $entryTime): array
    {
        $stored = config()->array('whatsapp.template_statuses') + ['REINSTATED' => 'approved'];
        $status = $stored[(string) ($value['event'] ?? '')] ?? null;
        $name = (string) ($value['message_template_name'] ?? '');
        $language = (string) ($value['message_template_language'] ?? '');

        if ($status === null || $name === '' || $language === '') {
            return [];
        }

        $reason = $value['reason'] ?? null;

        return [new WhatsAppTemplateStatus($name, $language, (string) $status, is_string($reason) && $reason !== 'NONE' ? mb_substr($reason, 0, 255) : null, is_numeric($entryTime) ? CarbonImmutable::createFromTimestampUTC((int) $entryTime) : null)];
    }
}
