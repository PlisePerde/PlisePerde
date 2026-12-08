<?php

declare(strict_types=1);

namespace App\Http\Controllers\Messaging;

use App\Services\Messaging\WhatsAppProviders;
use App\Services\Messaging\WhatsAppWebhookInbox;
use App\Services\Security\NetworkAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * Technical endpoint for Meta's WhatsApp webhook: GET answers the subscription handshake, POST takes signed status and template
 * events, stored before answering (SSY-05). It stays answerable while sending is switched off so late reports are not lost.
 */
final readonly class WhatsAppWebhookController
{
    private const array HEADERS = ['X-Robots-Tag' => 'noindex, nofollow'];

    public function __construct(private WhatsAppProviders $providers, private WhatsAppWebhookInbox $inbox) {}

    public function verify(Request $request): Response
    {
        $challenge = $this->providers->forWebhook()->answerHandshake((string) $request->query('hub_mode'), (string) $request->query('hub_verify_token'), (string) $request->query('hub_challenge'));

        if ($challenge === null) {
            return response('', HttpStatus::HTTP_FORBIDDEN, self::HEADERS);
        }

        return response($challenge, HttpStatus::HTTP_OK, self::HEADERS + ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request): Response
    {
        $signature = (string) $request->header(config()->string('whatsapp.signature_header'));

        if (! $this->inbox->receive($this->providers->forWebhook(), $request->getContent(), $signature)) {
            Log::warning('WhatsApp webhook rejected: invalid signature or body.', ['ip' => $request->ip() === null ? null : NetworkAddress::anonymise($request->ip())]);

            return response('', HttpStatus::HTTP_UNAUTHORIZED, self::HEADERS);
        }

        return response('', HttpStatus::HTTP_OK, self::HEADERS);
    }
}
