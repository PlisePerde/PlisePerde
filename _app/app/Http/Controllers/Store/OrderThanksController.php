<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\Order;
use App\Services\Analytics\MetaCapi\SendPurchaseToMeta;
use App\Services\Consent\ConsentCookie;
use App\Services\Orders\OrderLinks;
use App\Services\Orders\OrderThanksPage;
use App\Services\Routing\StorePages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Order confirmation, reached by the unguessable public id only (SPR-09). It shows the transfer details while payment is open.
 */
final readonly class OrderThanksController
{
    public function __construct(private OrderLinks $links, private SendPurchaseToMeta $meta, private ConsentCookie $consent, private OrderThanksPage $page, private StorePages $pages) {}

    public function __invoke(Request $request, string $publicId): View|RedirectResponse
    {
        $order = Order::findByPublicId($publicId);
        $owner = $order instanceof Order && Auth::id() !== null && $order->user_id === Auth::id();

        // An unknown id and a known one without a valid link answer alike, so the page does not tell which orders exist.
        if (! $order instanceof Order || (! $owner && ! $this->links->isValid($request))) {
            $lookup = redirect($this->pages->url('order.lookup'));

            // Only a link this site really signed may say it expired; anything else answers exactly like an unknown order.
            return $this->links->isExpired($request) ? $lookup->with('order_link_expired', true) : $lookup;
        }

        $this->meta->handle($order, $this->consent->id($request), $request->url());

        return view('store.order-thanks', $this->page->data($order, $request, $owner));
    }
}
