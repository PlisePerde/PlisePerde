<?php

declare(strict_types=1);

namespace App\Http\Controllers\Shipping;

use App\Contracts\ShippingProvider;
use App\Services\Security\NetworkAddress;
use App\Services\Shipping\CarrierRegistry;
use App\Services\Shipping\TrackingWebhookInbox;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * Technical endpoint for carrier tracking notifications: signature on the raw body, applied once (ENT-11, ENT-13, KRG-32).
 * A forged request gets 401 and a log line without its body; only switched-on carriers have an endpoint (CarrierRegistry).
 */
final readonly class ShippingWebhookController
{
    private const array HEADERS = ['X-Robots-Tag' => 'noindex, nofollow'];

    public function __construct(private CarrierRegistry $carriers, private TrackingWebhookInbox $inbox) {}

    public function __invoke(Request $request, string $carrier): Response
    {
        $driver = $this->carriers->find($carrier);
        abort_if(! $driver instanceof ShippingProvider, HttpStatus::HTTP_NOT_FOUND);

        $signature = (string) $request->header(config()->string('shipping.webhook_signature_header'));

        if (! $this->inbox->receive($driver, $request->getContent(), $signature)) {
            Log::warning('Shipping webhook rejected: invalid signature or body.', ['carrier' => $driver->code(), 'ip' => $request->ip() === null ? null : NetworkAddress::anonymise($request->ip())]);

            return response('', HttpStatus::HTTP_UNAUTHORIZED, self::HEADERS);
        }

        return response('', HttpStatus::HTTP_OK, self::HEADERS);
    }
}
