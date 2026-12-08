<?php

declare(strict_types=1);

namespace App\Http\Controllers\Messaging;

use App\Services\Messaging\EmailFeedbackWebhook;
use App\Services\Security\NetworkAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * Technical endpoint for e-mail bounce and complaint notifications: signature on the raw body, stored before answering (SSY-05).
 */
final readonly class EmailWebhookController
{
    private const array HEADERS = ['X-Robots-Tag' => 'noindex, nofollow'];

    public function __construct(private EmailFeedbackWebhook $feedback) {}

    public function __invoke(Request $request): Response
    {
        $signature = (string) $request->header(config()->string('messaging.webhook_signature_header'));

        if (! $this->feedback->receive($request->getContent(), $signature)) {
            Log::warning('E-mail webhook rejected: invalid signature or body.', ['ip' => $request->ip() === null ? null : NetworkAddress::anonymise($request->ip())]);

            return response('', HttpStatus::HTTP_UNAUTHORIZED, self::HEADERS);
        }

        return response('', HttpStatus::HTTP_OK, self::HEADERS);
    }
}
