<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Automations\AbandonedCheckouts;
use App\Services\Automations\RestoredCartCheck;
use App\Services\Routing\SignedPath;
use App\Services\Routing\StorePages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Opens the cart behind an abandoned-checkout link (OTM-36…37). Reusable until it expires; an expired or unknown link
 * shows a short explanation instead of an error page.
 */
final readonly class RecoverCartController
{
    public function __construct(private AbandonedCheckouts $checkouts, private StorePages $pages, private RestoredCartCheck $check) {}

    public function __invoke(Request $request, string $token): View|RedirectResponse
    {
        $recovered = SignedPath::isValid($request) ? $this->checkouts->recover($token, $this->heldToken($request)) : null;

        if ($recovered === null) {
            return view('store.recover-expired');
        }

        $this->check->run($recovered['cart']);

        if ($recovered['guest_token'] !== null) {
            Cookie::queue(Cookie::make(config()->string('cart.cookie'), $recovered['guest_token'], config()->integer('cart.cookie_minutes'), '/', null, $request->isSecure(), true, false, 'lax'));
        }

        return redirect($this->pages->url('cart', [], $recovered['cart']->locale));
    }

    private function heldToken(Request $request): ?string
    {
        $cookie = $request->cookie(config()->string('cart.cookie'));

        return is_string($cookie) && $cookie !== '' ? $cookie : null;
    }
}
