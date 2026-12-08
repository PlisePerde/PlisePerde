<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\WhatsAppProvider;
use App\Data\Messaging\WhatsAppResult;
use App\Data\Messaging\WhatsAppTemplateStatus;
use App\Data\Messaging\WhatsAppWebhookBatch;

/**
 * In-memory WhatsApp channel for local work and tests: nothing leaves the machine (TDA-07, TST-07).
 */
final class FakeWhatsAppProvider implements WhatsAppProvider
{
    private const string VERIFY_TOKEN = 'fake-whatsapp-verify-token';

    /** @var list<array{recipient: string, template: string, language: string, parameters: list<string>, reference: string}> */
    public array $sent = [];

    /** @var list<WhatsAppTemplateStatus> */
    public array $templateList = [];

    public bool $rejects = false;

    public function __construct(private readonly WhatsAppWebhookParser $parser) {}

    public function code(): string
    {
        return 'fake';
    }

    public function sendTemplate(string $recipient, string $templateName, string $providerLanguage, array $parameters, string $reference): WhatsAppResult
    {
        if ($this->rejects) {
            return new WhatsAppResult(false, null, 'INVALID_RECIPIENT');
        }

        $this->sent[] = ['recipient' => $recipient, 'template' => $templateName, 'language' => $providerLanguage, 'parameters' => $parameters, 'reference' => $reference];

        return new WhatsAppResult(true, 'wamid.fake-'.count($this->sent));
    }

    public function templates(): array
    {
        return $this->templateList;
    }

    public function parseWebhook(string $rawBody, string $signature): ?WhatsAppWebhookBatch
    {
        return hash_equals($this->sign($rawBody), $signature) ? $this->parser->parse($rawBody) : null;
    }

    public function answerHandshake(string $mode, string $token, string $challenge): ?string
    {
        return $mode === 'subscribe' && hash_equals(self::VERIFY_TOKEN, $token) ? $challenge : null;
    }

    public function sign(string $rawBody): string
    {
        return 'sha256='.hash_hmac('sha256', $rawBody, config()->string('app.key'));
    }

    public function verifyToken(): string
    {
        return self::VERIFY_TOKEN;
    }
}
