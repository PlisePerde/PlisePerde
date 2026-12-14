<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use App\Services\Identity\AuthGuards;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides whether a request may be answered from, and a response stored in, the guest page cache (ONB-07, CRW-16).
 * A visitor who is signed in or already holds a cart cookie sees personal values (tab bar badge, account link), so they never touch it.
 */
final readonly class PageCacheEligibility
{
    public function __construct(private PageCacheQuery $query) {}

    public function allowsRequest(Request $request): bool
    {
        if (! config()->boolean('page_cache.enabled') || ! $request->isMethod('GET') || $request->headers->has('X-Livewire')) {
            return false;
        }

        if (Auth::check() || Auth::guard(AuthGuards::STAFF)->check() || $request->cookies->has(config()->string('cart.cookie'))) {
            return false;
        }

        // A page reached by a form's redirect shows that form's answer (a flashed message or errors), which no stored copy holds.
        if ($this->carriesFormAnswer($request)) {
            return false;
        }

        $name = $request->route()?->getName();

        if (! is_string($name) || ! Str::is(array_map(strval(...), config()->array('page_cache.routes')), $name)) {
            return false;
        }

        return $this->query->keyPart($request->query(), app()->getLocale()) !== null;
    }

    public function allowsStoring(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        return ! $this->carriesFormAnswer($request);
    }

    private function carriesFormAnswer(Request $request): bool
    {
        $session = $request->hasSession() ? $request->session() : null;

        return $session !== null && ($session->has('errors') || $session->get('_flash.old', []) !== []);
    }
}
