<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Localization\Locales;
use App\Services\Routing\CanonicalOrigin;
use App\Services\Routing\PathCase;
use App\Services\Routing\RedirectResolver;
use App\Services\Routing\TrailingSlashPolicy;
use App\ValueObjects\ResolvedRedirect;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * One redirect to the canonical address, whatever is wrong with the request (URL-49): scheme and host (CanonicalOrigin), double
 * slashes (URL-21), letter case (URL-20, ADR-0026), the default-language prefix (YON-13), the trailing slash (YON-06) and, when the
 * corrected address is itself an old one, its stored or removed-content redirect, so no chain is ever sent.
 * Only GET and HEAD are touched; webhooks, API and Livewire endpoints and signed links are exempt, files keep their path.
 */
final readonly class NormalizeUrl
{
    /** The home page has one address; the script name that serves it (TD-087) redirects there. */
    private const string FRONT_CONTROLLER = '/index.php';

    public function __construct(
        private Locales $locales,
        private TrailingSlashPolicy $policy,
        private PathCase $case,
        private CanonicalOrigin $origin,
        private RedirectResolver $redirects,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = $request->getPathInfo();

        // A signed link is valid only for the exact path it was signed with, so redirecting it would break it; a made-up
        // `signature` value proves nothing and gets the canonical address like any other request.
        if ($this->isMachineEndpoint($path) || ($request->query->has('signature') && $request->hasValidSignature())) {
            return $next($request);
        }

        $origin = $this->origin->redirectFor($request);
        $canonical = $path === self::FRONT_CONTROLLER ? '/' : ($this->policy->exempts($path) ? $this->withoutFileSlash($path) : $this->canonical($path));

        if ($origin === null && $canonical === $path) {
            return $next($request);
        }

        $resolved = $this->policy->exempts($path) || $path === self::FRONT_CONTROLLER ? null : $this->finalDestination($canonical);
        $resolved?->record?->recordHit();
        $query = $request->getQueryString();

        // Not redirect()->to(): Laravel's URL generator trims the trailing slash this rule exists to enforce.
        return new RedirectResponse(
            ($origin ?? $request->getSchemeAndHttpHost()).($resolved->targetPath ?? $canonical).($query === null || $query === '' ? '' : '?'.$query),
            $resolved->status ?? 301,
        );
    }

    /**
     * A file address ("/robots.txt") has one form, the one without a slash; "/robots.txt/" redirects to it (URL-rules: technical endpoints take no slash).
     */
    private function withoutFileSlash(string $path): string
    {
        $segments = explode('/', rtrim($path, '/'));
        $last = end($segments);

        return $path !== '/' && str_ends_with($path, '/') && preg_match(config()->string('urls.extension_pattern'), $last) === 1 ? rtrim($path, '/') : $path;
    }

    private function isMachineEndpoint(string $path): bool
    {
        $first = TrailingSlashPolicy::lowercase(explode('/', ltrim($path, '/'))[0]);

        return in_array($first, config()->array('urls.slashless_prefixes'), true) && ! preg_match(config()->string('urls.extension_pattern'), $path);
    }

    private function canonical(string $path): string
    {
        $canonical = $this->case->canonical((string) preg_replace('#/{2,}#', '/', $path));
        $defaultPrefix = $this->defaultLocalePrefix();

        if ($defaultPrefix !== null && ($canonical === $defaultPrefix || str_starts_with($canonical, $defaultPrefix.'/'))) {
            $canonical = substr($canonical, strlen($defaultPrefix));
        }

        $canonical = '/'.trim($canonical, '/');

        return $canonical === '/' ? '/' : $canonical.'/';
    }

    /**
     * Where the corrected address itself leads; a gone address keeps its own 410, answered after this one redirect.
     */
    private function finalDestination(string $path): ?ResolvedRedirect
    {
        try {
            $resolved = $this->redirects->resolve($path);
        } catch (LogicException|QueryException) {
            return null;
        }

        return $resolved instanceof ResolvedRedirect && ! $resolved->isGone() ? $resolved : null;
    }

    private function defaultLocalePrefix(): ?string
    {
        try {
            return '/'.$this->locales->default()->code;
        } catch (LogicException|QueryException) {
            return null;
        }
    }
}
