<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Messaging\WhatsAppResult;
use App\Data\Messaging\WhatsAppTemplateStatus;
use App\Data\Messaging\WhatsAppWebhookBatch;
use App\Exceptions\Messaging\WhatsAppConfigurationException;
use Illuminate\Http\Client\RequestException;

/**
 * One WhatsApp business channel (BLD-03). Only approved templates can be sent (BLD-08); the provider pushes message status
 * and template approval changes to a signed webhook. Drivers are called outside database transactions.
 */
interface WhatsAppProvider
{
    public function code(): string;

    /**
     * @param  string  $recipient  E.164 number such as +905550000000
     * @param  string  $providerLanguage  the language code of the template at the provider (for example en_US)
     * @param  list<string>  $parameters  body values in the order of the template's placeholders
     *
     * @throws WhatsAppConfigurationException when the account details are not set
     */
    public function sendTemplate(string $recipient, string $templateName, string $providerLanguage, array $parameters, string $reference): WhatsAppResult;

    /**
     * Every template of the business account with its approval state.
     *
     * @return list<WhatsAppTemplateStatus>
     *
     * @throws WhatsAppConfigurationException when the account details are not set
     * @throws RequestException when the provider refuses the list
     */
    public function templates(): array;

    /**
     * Verifies the signature on the raw body and reads the events; null when the signature is invalid or the body unreadable.
     */
    public function parseWebhook(string $rawBody, string $signature): ?WhatsAppWebhookBatch;

    /**
     * Answers the subscription handshake: the challenge to echo back, or null when the token is wrong.
     */
    public function answerHandshake(string $mode, string $token, string $challenge): ?string;
}
