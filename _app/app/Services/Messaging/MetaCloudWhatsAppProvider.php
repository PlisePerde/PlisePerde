<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\WhatsAppProvider;
use App\Data\Messaging\WhatsAppResult;
use App\Data\Messaging\WhatsAppTemplateStatus;
use App\Data\Messaging\WhatsAppWebhookBatch;
use App\Exceptions\Messaging\WhatsAppConfigurationException;
use App\Settings\MessagingSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp Business Cloud API of Meta (developers.facebook.com/documentation/business-messaging/whatsapp, 2026):
 * - send: POST {base}/{version}/{phone_number_id}/messages with {messaging_product: whatsapp, to, type: template, template: {name, language.code, components[body].parameters[text]}}; the answer lists messages[].id (wamid);
 * - templates: GET {base}/{version}/{business_account_id}/message_templates?fields=name,language,status,rejected_reason, paged with the `after` cursor;
 * - webhook: GET handshake (hub.mode, hub.verify_token, hub.challenge → echo the challenge) and POST signed with X-Hub-Signature-256 = sha256=HMAC(app secret, raw body).
 * The shop's own credentials come from the encrypted messaging settings; with any of them missing every call fails with a clear
 * configuration error before a request leaves the server.
 */
final readonly class MetaCloudWhatsAppProvider implements WhatsAppProvider
{
    private const string SIGNATURE_PREFIX = 'sha256=';

    public function __construct(private MessagingSettings $settings, private WhatsAppWebhookParser $parser) {}

    public function code(): string
    {
        return 'meta';
    }

    public function sendTemplate(string $recipient, string $templateName, string $providerLanguage, array $parameters, string $reference): WhatsAppResult
    {
        $this->assertConfigured(['whatsapp_phone_number_id', 'whatsapp_access_token']);

        $template = ['name' => $templateName, 'language' => ['code' => $providerLanguage]];

        if ($parameters !== []) {
            $template['components'] = [['type' => 'body', 'parameters' => array_map(static fn (string $value): array => ['type' => 'text', 'text' => $value], $parameters)]];
        }

        try {
            $response = $this->request()->post($this->base().'/'.$this->settings->whatsapp_phone_number_id.'/messages', [
                'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $recipient, 'type' => 'template', 'template' => $template,
            ]);
        } catch (ConnectionException) {
            // The message may already be with Meta: the caller must look for a status with this reference before sending again.
            return new WhatsAppResult(false, null, 'CONNECTION', true);
        }

        $messageId = $response->json('messages.0.id');

        if ($response->successful() && is_string($messageId)) {
            return new WhatsAppResult(true, $messageId);
        }

        return new WhatsAppResult(false, null, (string) ($response->json('error.code') ?? 'HTTP_'.$response->status()), $response->status() === 429 || $response->serverError());
    }

    public function templates(): array
    {
        $this->assertConfigured(['whatsapp_business_account_id', 'whatsapp_access_token']);

        $templates = [];
        $after = null;

        do {
            $query = ['fields' => 'name,language,status,rejected_reason', 'limit' => config()->integer('whatsapp.template_page_size')] + ($after === null ? [] : ['after' => $after]);
            $response = $this->request()->get($this->base().'/'.$this->settings->whatsapp_business_account_id.'/message_templates', $query);
            $response->throw();

            foreach ((array) $response->json('data', []) as $row) {
                $templates[] = new WhatsAppTemplateStatus(
                    (string) $row['name'], (string) $row['language'],
                    config()->array('whatsapp.template_statuses')[(string) ($row['status'] ?? '')] ?? 'disabled',
                    isset($row['rejected_reason']) && $row['rejected_reason'] !== 'NONE' ? mb_substr((string) $row['rejected_reason'], 0, 255) : null,
                );
            }

            $after = $response->json('paging.next') === null ? null : $response->json('paging.cursors.after');
        } while (is_string($after));

        return $templates;
    }

    public function parseWebhook(string $rawBody, string $signature): ?WhatsAppWebhookBatch
    {
        if (! WebhookSignature::accepts($rawBody, $signature, $this->settings->whatsapp_app_secret, $this->settings->whatsapp_app_secret_previous, self::SIGNATURE_PREFIX)) {
            return null;
        }

        return $this->parser->parse($rawBody);
    }

    public function answerHandshake(string $mode, string $token, string $challenge): ?string
    {
        $expected = (string) $this->settings->whatsapp_webhook_verify_token;

        return $mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token) ? $challenge : null;
    }

    /**
     * @param  list<string>  $required  setting names this call needs
     *
     * @throws WhatsAppConfigurationException
     */
    private function assertConfigured(array $required): void
    {
        $missing = array_values(array_filter($required, fn (string $name): bool => trim((string) $this->settings->{$name}) === ''));

        if ($missing !== []) {
            throw WhatsAppConfigurationException::missing($missing);
        }
    }

    private function request(): PendingRequest
    {
        return Http::timeout(config()->integer('whatsapp.timeout_seconds'))->acceptJson()->withToken((string) $this->settings->whatsapp_access_token);
    }

    private function base(): string
    {
        return rtrim(config()->string('whatsapp.base_url'), '/').'/'.config()->string('whatsapp.graph_version');
    }
}
