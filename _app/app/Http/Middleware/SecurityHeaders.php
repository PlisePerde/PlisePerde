<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Routing\AdminPath;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Security\AnalyticsCspSources;
use App\Services\Security\ContentSecurityPolicy;
use App\Services\Security\TurnstileVerifier;
use App\Services\Security\ViteDevCspSources;
use App\Services\Seo\CrawlEnvironment;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-request CSP nonce and the standard security headers; sent only by the application (GVN-01, HST-12).
 */
final readonly class SecurityHeaders
{
    public function __construct(private AdminPath $adminPath) {}

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Str::random(24);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        $policy = new ContentSecurityPolicy(
            config()->boolean('security.csp_unsafe_eval'),
            config()->string('security.csp_report_uri'),
        );

        $isPanel = $request->is($this->adminPath->current(), $this->adminPath->current().'/*') || $request->routeIs(...CustomerPanelPaths::routePatterns());
        $header = config()->boolean('security.csp_enforce') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';

        $response->headers->set($header, $isPanel ? $policy->panel($nonce, $this->merged($this->turnstileSources($request), app(ViteDevCspSources::class)->sources())) : $policy->storefront($nonce, $this->frameSources($request), $this->extraSources($request)));
        $response->headers->set('Reporting-Endpoints', $policy->reportingEndpoints());
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if (! $response->headers->has('Referrer-Policy')) {
            $response->headers->set('Referrer-Policy', config()->string('security.referrer_policy'));
        }

        $response->headers->set('Permissions-Policy', config()->string('security.permissions_policy'));
        // PHP names itself in this header (expose_php); public/.htaccess drops it on Apache, this covers every other server and the local one.
        header_remove('X-Powered-By');

        // Technical endpoints are not pages (url-rules.md §11).
        if (! $response->headers->has('X-Robots-Tag') && $request->routeIs(...config()->array('urls.noindex_routes'))) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        // ENV-06: a test copy of the shop is never indexed, whatever the proxy in front of it does.
        if (! CrawlEnvironment::isCrawlable()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', $this->hstsValue());
        }

        return $response;
    }

    /**
     * Preload needs includeSubDomains and a one-year max-age (hstspreload.org), so it is only sent when both hold.
     */
    private function hstsValue(): string
    {
        $maxAge = config()->integer('security.hsts_max_age_seconds');
        $subdomains = config()->boolean('security.hsts_include_subdomains');
        $preload = $subdomains && $maxAge >= config()->integer('security.hsts_preload_min_seconds') && config()->boolean('security.hsts_preload');

        return 'max-age='.$maxAge.($subdomains ? '; includeSubDomains' : '').($preload ? '; preload' : '');
    }

    /**
     * Hosts added per directive for what is switched on: measurement tags and the Turnstile check.
     *
     * @return array<string, list<string>>
     */
    private function extraSources(Request $request): array
    {
        $sources = $this->merged(app(AnalyticsCspSources::class)->forStorefront(), [
            'frame-src' => [config()->string('uploads.product_video.embed_host')],
            'img-src' => [config()->string('uploads.product_video.cover_host')],
        ]);

        $sources = $this->merged($sources, (array) $request->attributes->get('video_hosts', []));

        return $this->merged($this->merged($sources, $this->turnstileSources($request)), app(ViteDevCspSources::class)->sources());
    }

    /**
     * @param  array<string, list<string>>  $base
     * @param  array<string, list<string>>  $added
     * @return array<string, list<string>>
     */
    private function merged(array $base, array $added): array
    {
        foreach ($added as $directive => $hosts) {
            $base[$directive] = [...($base[$directive] ?? []), ...$hosts];
        }

        return $base;
    }

    /**
     * @return array<string, list<string>>
     */
    private function turnstileSources(Request $request): array
    {
        $verifier = app(TurnstileVerifier::class);

        return $verifier->widgetRendered($request) ? $verifier->cspSources() : [];
    }

    /**
     * Hosts a page may frame: the card payment page its provider, the contact page its map; every other page none.
     *
     * @return list<string>
     */
    private function frameSources(Request $request): array
    {
        if ($request->routeIs('card.payment*')) {
            return array_values(array_map(strval(...), config()->array('payments.frame_sources')));
        }

        if ($request->routeIs('contact*')) {
            return [config()->string('appointments.map_embed_host')];
        }

        return [];
    }
}
