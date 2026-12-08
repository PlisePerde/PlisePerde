<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\Order;
use App\Services\Reviews\ReviewLinks;
use App\Services\Routing\StorePages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The review form behind a signed invitation link (YRM-04, YRM-06). A bad, tampered or expired link leads to the order number plus
 * phone code path (YRM-05) and never tells whether the order exists.
 */
final readonly class ReviewFormController
{
    public function __invoke(Request $request, ReviewLinks $links, StorePages $pages, string $publicId): View|RedirectResponse
    {
        $expires = $links->expiry($request);

        if ($expires === null) {
            return redirect($pages->url('review.access'));
        }

        $order = Order::findByPublicId($publicId);
        abort_if(! $order instanceof Order, 403);

        return view('store.review-form', ['orderId' => $order->id, 'expires' => $expires]);
    }
}
