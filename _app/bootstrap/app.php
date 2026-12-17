<?php

declare(strict_types=1);

use App\Filament\Support\ExpiredResetLink;
use App\Http\Middleware\AddLogRequestId;
use App\Http\Middleware\AddTdmReservationHeader;
use App\Http\Middleware\ApplySessionLifetime;
use App\Http\Middleware\CaptureCouponLink;
use App\Http\Middleware\CompactStorefrontMarkup;
use App\Http\Middleware\ConditionalGet;
use App\Http\Middleware\HttpCacheHeaders;
use App\Http\Middleware\NoIndexLivewireUpdates;
use App\Http\Middleware\NormalizeUnicodeInput;
use App\Http\Middleware\NormalizeUrl;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\PrivateOrderPage;
use App\Http\Middleware\RecordNotFound;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServeGuestPageCache;
use App\Http\Middleware\SetLocaleFromUrl;
use App\Http\Middleware\TrustProxies;
use App\Services\Errors\ClientErrorJson;
use App\Services\Errors\DatabaseOutage;
use App\Services\Errors\ErrorReference;
use App\Services\Errors\ExpiredLinkPage;
use App\Services\Errors\MaintenanceNotice;
use App\Services\Errors\StorefrontErrorPage;
use App\Services\Operations\Health\QuerySignals;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\TrustedHosts;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as FrameworkMaintenance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\TrustProxies as FrameworkTrustProxies;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Maintenance mode that lets signed-in staff through (Q-115); the class name is the one `artisan down` looks for.
        $middleware->replace(FrameworkMaintenance::class, PreventRequestsDuringMaintenance::class);
        // Forwarded client IP and the CDN country header are believed only from the proxies named in TRUSTED_PROXIES (ADR 0030).
        $middleware->replace(FrameworkTrustProxies::class, TrustProxies::class);
        // Only the site's own host names are believed from the Host header (TD-055); local and test runs are exempt in the framework.
        $middleware->trustHosts(at: TrustedHosts::patterns(...), subdomains: false);
        $middleware->alias(['conditional' => ConditionalGet::class, 'private.order' => PrivateOrderPage::class]);
        $middleware->validateCsrfTokens(except: ['csp-report', 'webhooks/*', 'api/rum', 'api/banner-click']);
        // The consent choice lives in a plain first-party cookie that the browser script writes and reads (KVG-13, KVG-16).
        $middleware->encryptCookies(except: ['cookie_consent']);
        $middleware->prepend([AddLogRequestId::class, SecurityHeaders::class, HttpCacheHeaders::class, AddTdmReservationHeader::class, NormalizeUrl::class, SetLocaleFromUrl::class]);
        // The session lifetime setting applies to storefront requests too, so a member's session does not end at the framework default there (MUS-70).
        $middleware->web(prepend: [ApplySessionLifetime::class]);
        $middleware->append(NormalizeUnicodeInput::class);
        // The markup compactor sits inside the page cache, so a cached copy is already the light one (ADR-0824).
        $middleware->web(append: [NoIndexLivewireUpdates::class, CaptureCouponLink::class, ServeGuestPageCache::class, CompactStorefrontMarkup::class, RecordNotFound::class]);
        // Members sign in through the customer panel (/giris/); the framework's own "login" route does not exist.
        $middleware->redirectGuestsTo(static fn (): string => app(CustomerPanelPaths::class)->signIn());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A database that cannot be reached is a temporary outage (503), not a broken page (500); search engines keep the address.
        $exceptions->map(QueryException::class, static fn (QueryException $exception): Throwable => app(DatabaseOutage::class)->matches($exception)
            ? new ServiceUnavailableHttpException(app(MaintenanceNotice::class)->retryAfterSeconds(), previous: $exception)
            : $exception);
        // An expired password reset or verification link offers a new one instead of a bare 403.
        $exceptions->render(static fn (InvalidSignatureException $exception, Request $request): ?Response => app(ExpiredLinkPage::class)->render($exception, $request));
        $exceptions->context(fn (): array => ['error_reference' => app(ErrorReference::class)->value()]);
        // An expired or altered password reset link leads back to the request page, where a new one can be asked for (customer-panel.md §2.3).
        $exceptions->render(static fn (InvalidSignatureException $exception, Request $request): ?RedirectResponse => app(ExpiredResetLink::class)->redirect($request));
        // M22: deadlocks and lock wait timeouts are counted; the normal report still happens.
        $exceptions->report(static function (QueryException $exception): void {
            app(QuerySignals::class)->recordFailure($exception);
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! $request->attributes->get(ExpiredLinkPage::RENDERED, false)) {
                $response = app(StorefrontErrorPage::class)->upgrade($response, $exception, $request);
            }

            if ($response->getStatusCode() >= 400) {
                $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            }

            if ($response->getStatusCode() === 503 && ! $response->headers->has('Retry-After')) {
                $response->headers->set('Retry-After', (string) app(MaintenanceNotice::class)->retryAfterSeconds());
            }

            return $response;
        });
        // An unknown or refused API address answers with its status and a short message, never the debug trace (TD-251).
        $exceptions->render(static fn (Throwable $exception, Request $request): ?JsonResponse => app(ClientErrorJson::class)->render($exception, $request));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
