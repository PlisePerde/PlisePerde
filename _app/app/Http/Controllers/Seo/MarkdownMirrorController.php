<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\RedirectResolver;
use App\Services\Seo\ArchivedSlugLookup;
use App\Services\Seo\MarkdownMirror;
use App\ValueObjects\ResolvedRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /{slug}.md, /{locale}/{slug}.md and the /{segment}/{slug}.md of a brand page or a blog category page (AI-01…AI-10). A real 404 unless the public page exists and mirrors are on; the
 * answer carries the canonical page in a Link header and is never marked noindex (AI-10).
 */
final readonly class MarkdownMirrorController
{
    public function __invoke(Request $request, MarkdownMirror $mirror, Locales $locales, RedirectResolver $redirects, ArchivedSlugLookup $archived): Response|RedirectResponse
    {
        $slug = (string) $request->route('slug');
        $locale = $request->route('locale');
        $current = app()->getLocale();

        // The default language has no prefix (like the HTML page): `/tr/x.md` would be a second address of the same text.
        abort_if(is_string($locale) && ($locale !== $current || $locale === $locales->default()->code), 404);

        $brand = $request->routeIs('mirror.brand', 'mirror.brand.*');
        $category = $request->routeIs('mirror.category', 'mirror.category.*');
        $author = $request->routeIs('mirror.author', 'mirror.author.*');
        // An author's old address (the public id) follows the page to its address word (ADR-0830).
        $movedAuthor = $author ? $mirror->movedAuthorUrl((string) $request->route('publicId'), $current) : null;

        if ($movedAuthor !== null) {
            return new RedirectResponse($request->getSchemeAndHttpHost().$movedAuthor, 301);
        }

        $result = match (true) {
            $brand => $mirror->forBrand($slug, $current),
            $category => $mirror->forBlogCategory($slug, $current),
            $author => $mirror->forAuthor((string) $request->route('publicId'), $current),
            default => $mirror->for($slug, $current),
        };

        if ($result === null && ($brand || $category || $author)) {
            abort(404);
        }

        if ($result === null) {
            // A page that moved keeps its mirror reachable: the old `.md` goes to the new page's `.md` in one 301.
            $moved = $redirects->resolve(($current === $locales->default()->code ? '/' : '/'.$current.'/').$slug.'/');
            // An archived page or post is gone for good, like its HTML page (410), not a page that never existed.
            abort_if(! $moved instanceof ResolvedRedirect && $archived->isArchived($slug, $current), 410);
            abort_if(! $moved instanceof ResolvedRedirect, 404);
            abort_if($moved->isGone() || $moved->targetPath === null, 410);
            $moved->record?->recordHit();

            $target = rtrim($moved->targetPath, '/');
            // A page that moved to a home page goes to that language's home mirror (`/index.md`, `/en/index.md`), not to `.md` after the host.
            $target = $target === '' || in_array(ltrim($target, '/'), $locales->codes(), true) ? $target.'/'.MarkdownMirror::HOME_SLUG : $target;

            // Not redirect()->to(): the target is an absolute address on the requested host.
            return new RedirectResponse($request->getSchemeAndHttpHost().$target.'.md', $moved->status);
        }

        $response = response($result['body'], 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
            'Link' => '<'.$result['canonical'].'>; rel="canonical"',
            'ETag' => '"'.hash('xxh3', $result['body']).'"',
            'Last-Modified' => $result['modified']->toRfc7231String(),
        ]);

        // A page crawlers must not index keeps that rule on its mirror, the one exception to AI-10 (AI-04).
        if (($result['noindex'] ?? false) === true) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        $response->isNotModified($request);

        return $response;
    }
}
