<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Contracts\PaymentProvider;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Services\Payments\FakeHostedCheckoutProvider;
use App\Services\Payments\FakePaymentProvider;
use App\Services\Payments\HostedNotificationInbox;
use App\Services\Payments\HostedPayments;
use App\Services\Payments\PaymentWebhookInbox;
use App\Services\Security\NetworkAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Technical endpoint for provider notifications: signature on the raw body, stored before answering (ODM-13).
 */
final readonly class PaymentWebhookController
{
    private const array HEADERS = ['X-Robots-Tag' => 'noindex, nofollow'];

    public function __construct(private PaymentWebhookInbox $inbox, private HostedNotificationInbox $hostedInbox, private HostedPayments $payments, private OrderLinks $links) {}

    public function __invoke(Request $request, string $provider): Response|RedirectResponse
    {
        $hosted = config()->array('payments.hosted')[$provider] ?? null;

        if (is_array($hosted) && ($provider !== FakeHostedCheckoutProvider::CODE || ! app()->isProduction())) {
            /** @var array{class: class-string<HostedCheckoutProvider>, respond: string, method: string} $hosted */
            return $this->hostedNotification($request, $hosted);
        }

        $class = config()->array('payments.providers')[$provider] ?? null;

        if (! is_string($class) || ($provider === FakePaymentProvider::CODE && app()->isProduction())) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $driver = app($class);
        abort_unless($driver instanceof PaymentProvider, Response::HTTP_NOT_FOUND);

        $accepted = $this->inbox->receive($driver, $request->getContent(), (string) $request->header(config()->string('payments.webhook_signature_header')));

        if (! $accepted) {
            $this->logRejected($driver->code(), $request);
        }

        return response('', $accepted ? Response::HTTP_OK : Response::HTTP_BAD_REQUEST, self::HEADERS);
    }

    /**
     * Notification of a provider-hosted card form. Nothing in it is trusted before the driver verifies it (PayTR hash, iyzico token
     * lookup). PayTR needs a plain "OK" for every verified notification, repeated ones included; iyzico sends the customer's browser,
     * which we send on to the order page. An unverifiable notification gets 400 and changes nothing.
     *
     * @param  array{class: class-string<HostedCheckoutProvider>, respond: string, method: string}  $hosted
     */
    private function hostedNotification(Request $request, array $hosted): Response|RedirectResponse
    {
        $driver = app($hosted['class']);
        abort_unless($driver instanceof HostedCheckoutProvider, Response::HTTP_NOT_FOUND);

        $outcome = $driver->resolveCallback($request->all());

        if ($outcome === null) {
            $this->logRejected($driver->code(), $request);

            return response('', Response::HTTP_BAD_REQUEST, self::HEADERS);
        }

        $this->hostedInbox->receive($driver, $outcome);

        if ($hosted['respond'] === 'ok') {
            return response('OK', Response::HTTP_OK, self::HEADERS + ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $order = $this->payments->orderOf($outcome);

        return redirect()->to($order instanceof Order ? $this->links->signed($order) : url('/'))->withHeaders(self::HEADERS);
    }

    /** A refused notification is counted in the log without its body or any personal data (payments.md). */
    private function logRejected(string $provider, Request $request): void
    {
        Log::warning('Payment webhook rejected: invalid signature or body.', ['provider' => $provider, 'ip' => $request->ip() === null ? null : NetworkAddress::anonymise($request->ip())]);
    }
}
