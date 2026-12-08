<?php

declare(strict_types=1);

namespace App\Data\Messaging;

/**
 * The verified events of one webhook call.
 */
final readonly class WhatsAppWebhookBatch
{
    /**
     * @param  list<WhatsAppStatusReport>  $statuses
     * @param  list<WhatsAppTemplateStatus>  $templates
     * @param  list<WhatsAppInboundReply>  $replies
     */
    public function __construct(public array $statuses = [], public array $templates = [], public array $replies = []) {}
}
