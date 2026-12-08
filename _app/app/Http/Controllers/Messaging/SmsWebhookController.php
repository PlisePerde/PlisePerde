<?php

declare(strict_types=1);

namespace App\Http\Controllers\Messaging;

use App\Contracts\ReportsSmsDelivery;
use App\Services\Messaging\SmsDeliveryWebhookInbox;
use App\Services\Messaging\SmsProviders;
use App\Services\Security\NetworkAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * Technical endpoint for SMS delivery reports: signature on the raw body, stored before answering (SSY-05).
 * Only the active driver has an endpoint, and only when it can receive reports.
 */
final readonly class SmsWebhookController
{
    private const array HEADERS = ['X-Robots-Tag' => 'noindex, nofollow'];

    public function __construct(private SmsProviders $providers, private SmsDeliveryWebhookInbox $inbox) {}

    public function __invoke(Request $request, string $provider): Response
    {
        $driver = $this->providers->active();
        abort_unless($driver instanceof ReportsSmsDelivery && $driver->code() === $provider, HttpStatus::HTTP_NOT_FOUND);

        $signature = (string) $request->header(config()->string('messaging.webhook_signature_header'));

        if (! $this->inbox->receive($driver, $request->getContent(), $signature)) {
            Log::warning('SMS webhook rejected: invalid signature or body.', ['provider' => $driver->code(), 'ip' => $request->ip() === null ? null : NetworkAddress::anonymise($request->ip())]);

            return response('', HttpStatus::HTTP_UNAUTHORIZED, self::HEADERS);
        }

        return response('', HttpStatus::HTTP_OK, self::HEADERS);
    }
}
