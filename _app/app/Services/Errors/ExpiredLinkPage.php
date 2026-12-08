<?php

declare(strict_types=1);

namespace App\Services\Errors;

use App\Services\Routing\CustomerPanelPaths;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpFoundation\Response;

/**
 * An email verification link whose time passed gets its own page with a way to a new one instead of a bare 403
 * (error-empty-states.md, expired links). An expired password reset link leads to the request page instead
 * (ExpiredResetLink, url-rules.md). Every other invalid signature keeps the plain answer.
 */
final readonly class ExpiredLinkPage
{
    /** Request attribute set once this page answered the request. */
    public const string RENDERED = 'expired_link_page';

    public function render(InvalidSignatureException $exception, Request $request): ?Response
    {
        $route = (string) $request->route()?->getName();

        // "filament.{panel of the language}.auth.{page}": the answer stays in the panel the link belongs to.
        $segments = explode('.', $route);

        if ($segments[0] !== 'filament' || ! CustomerPanelPaths::isPanelId($segments[1] ?? null) || ($segments[2] ?? '') !== 'auth' || str_contains($route, 'password-reset')) {
            return null;
        }

        // Addresses come from the route names, so no service depends on the panel library.
        $url = route('filament.'.$segments[1].'.auth.email-verification.prompt');

        // The error handler must leave this answer as it is instead of dressing it as the generic refusal.
        $request->attributes->set(self::RENDERED, true);

        return response()->view('store.expired-link', ['url' => $url], $exception->getStatusCode(), ['X-Robots-Tag' => 'noindex, nofollow']);
    }
}
