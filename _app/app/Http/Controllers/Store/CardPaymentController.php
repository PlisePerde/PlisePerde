<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\HostedCheckoutProvider;
use App\Enums\OrderStatus;
use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Exceptions\Payments\ProviderException;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Services\Payments\FakeHostedCheckoutProvider;
use App\Services\Payments\HostedCheckoutRequests;
use App\Services\Payments\HostedPayments;
use App\Services\Routing\StorePages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The card payment page of an order that waits for its payment (SPT-38, SPT-39). It is reached through the order's signed link
 * or by its owner; the order itself decides everything (amount, buyer, address). The hosted form opens in an iframe (PayTR) or by
 * redirect (iyzico); the result arrives only through the verified notification, never from what the browser says.
 */
final readonly class CardPaymentController
{
    public function __construct(private OrderLinks $links, private HostedPayments $payments, private HostedCheckoutRequests $requests, private StorePages $pages) {}

    public function __invoke(Request $request, string $publicId): View|RedirectResponse
    {
        $order = Order::findByPublicId($publicId);
        $owner = $order instanceof Order && Auth::id() !== null && $order->user_id === Auth::id();

        // An unknown order and an order the visitor may not open answer the same, so the page never tells whether an id exists.
        if (! $order instanceof Order || (! $owner && ! $this->links->isValid($request))) {
            $lookup = redirect($this->pages->url('order.lookup'));

            // Only a link this site really signed may say it expired; anything else answers exactly like an unknown order.
            return $this->links->isExpired($request) ? $lookup->with('order_link_expired', true) : $lookup;
        }

        $hosted = $this->hostedFor($order);

        if ($order->status !== OrderStatus::PendingPayment || $hosted === null) {
            return redirect()->to($this->links->signed($order));
        }

        [$code, $config] = $hosted;
        $driver = app($config['class']);
        abort_unless($driver instanceof HostedCheckoutProvider, 404);

        try {
            $session = $this->payments->begin($order, $driver, $this->requests->forOrder($order, (string) $request->ip(), route('webhooks.payments', ['provider' => $code])));
        } catch (PaymentNotAllowedException|ProviderException) {
            return view('store.card-payment', ['order' => $order, 'session' => null, 'orderUrl' => $this->links->signed($order)])->with('failed', true);
        }

        if (! $session->hasSecureUrl()) {
            return view('store.card-payment', ['order' => $order, 'session' => null, 'orderUrl' => $this->links->signed($order)])->with('failed', true);
        }

        if ($session->isRedirect()) {
            return redirect()->away($session->url);
        }

        return view('store.card-payment', ['order' => $order, 'session' => $session, 'orderUrl' => $this->links->signed($order)]);
    }

    /**
     * @return array{string, array{class: class-string<HostedCheckoutProvider>, respond: string, method: string}}|null
     */
    private function hostedFor(Order $order): ?array
    {
        $drivers = config()->array('payments.hosted');

        if (config()->boolean('payments.use_fake_hosted') && ! app()->isProduction() && isset($drivers[FakeHostedCheckoutProvider::CODE])) {
            return [FakeHostedCheckoutProvider::CODE, $drivers[FakeHostedCheckoutProvider::CODE]];
        }

        foreach ($drivers as $code => $config) {
            if ($code !== FakeHostedCheckoutProvider::CODE && $config['method'] === $order->payment_method->value) {
                return [(string) $code, $config];
            }
        }

        return null;
    }
}
