<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Promotions\CouponService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shared coupon link `/{slug}/?kupon=CODE` (KMP-34, URL-46, URL-47): the code goes into the session for the checkout form and the
 * visitor is sent to the same address without the parameter, so the page that is cached and indexed never carries a code.
 * A malformed code is dropped and the page opens normally (KMP-36). The code itself is judged at checkout, never here.
 */
final readonly class CaptureCouponLink
{
    public function __construct(private CouponService $coupons) {}

    public function handle(Request $request, Closure $next): Response
    {
        $parameter = config()->string('coupons.link_parameter');

        if (! in_array($request->method(), ['GET', 'HEAD'], true) || ! $request->query->has($parameter) || $request->query->has('signature')) {
            return $next($request);
        }

        $code = $this->coupons->normalize((string) $request->query($parameter));

        if (preg_match(config()->string('coupons.code_pattern'), $code) === 1) {
            $request->session()->put(config()->string('coupons.link_session_key'), $code);
        }

        $query = $request->query();
        unset($query[$parameter]);
        $queryString = http_build_query($query);

        // Not redirect()->to(): Laravel's URL generator trims the trailing slash that every page address carries.
        return new RedirectResponse($request->getSchemeAndHttpHost().$request->getPathInfo().($queryString === '' ? '' : '?'.$queryString), config()->integer('coupons.link_redirect_status'));
    }
}
