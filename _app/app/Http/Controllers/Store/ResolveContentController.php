<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Models\Slug;
use App\Services\Content\DefaultLanguageVersion;
use App\Services\Localization\Locales;
use App\Services\Routing\RedirectResolver;
use App\Services\Routing\SlugLookup;
use App\Services\Store\ContentVersions;
use App\ValueObjects\ResolvedRedirect;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The single root-level resolver (ADR-0004). It only finds the type of an address and where an old one leads: the slug registry
 * first, then the redirect rules (RedirectResolver). Unpublished or untranslated content is a real 404, removed content a 410
 * unless a redirect or its category takes the visitor (URL-50, CRW-07, CRW-08, PM-13).
 */
final readonly class ResolveContentController
{
    private const string PATH_PATTERN = '#^/(?:([a-z]{2})/)?([a-z0-9]+(?:-[a-z0-9]+)*)/$#';

    private const int SLUG_COLUMN_LENGTH = 160;

    /** Request attribute with the product cards the 410 page offers instead of a removed product. */
    public const string GONE_PRODUCTS = 'gone_similar_products';

    public function __construct(private Locales $locales, private SlugLookup $slugs, private RedirectResolver $redirects, private ContentVersions $versions, private DefaultLanguageVersion $defaultLanguage) {}

    public function __invoke(Request $request): View|Response
    {
        $path = $request->getPathInfo();

        // Nothing this long was ever stored, so no query is spent on it (routing.md "Sınır Durumları").
        abort_if(strlen($path) > config()->integer('urls.max_path_length'), 404);

        $locale = app()->getLocale();
        $name = $this->slugName($path, $locale);
        $slug = $name === null ? null : $this->slugs->find($locale, $name);

        if ($slug instanceof Slug) {
            try {
                return $this->page($slug)->show($slug, $locale, $request);
            } catch (HttpExceptionInterface $exception) {
                if (! in_array($exception->getStatusCode(), [Response::HTTP_NOT_FOUND, Response::HTTP_GONE], true)) {
                    throw $exception;
                }

                $redirect = $this->follow($this->redirects->resolve($path), $request);

                if ($redirect instanceof RedirectResponse) {
                    return $redirect;
                }

                if ($exception->getStatusCode() === Response::HTTP_NOT_FOUND) {
                    $this->defaultLanguage->offer($request, $slug, $locale);
                }

                throw $exception;
            }
        }

        $redirect = $this->follow($this->redirects->resolve($path), $request);

        if ($redirect instanceof RedirectResponse) {
            return $redirect;
        }

        if ($name !== null) {
            $this->versions->refuseForeignSlug($name, $locale);
        }

        abort(404);
    }

    /**
     * The slug a content address names in the language of the request, null when the path is not such an address.
     */
    private function slugName(string $path, string $locale): ?string
    {
        if (preg_match(self::PATH_PATTERN, $path, $match) !== 1 || strlen($match[2]) > self::SLUG_COLUMN_LENGTH) {
            return null;
        }

        // The default language has no prefix; any other prefix must be the language of the request (SetLocaleFromUrl).
        $expected = $locale === $this->locales->default()->code ? '' : $locale;

        return $match[1] === $expected ? $match[2] : null;
    }

    private function page(Slug $slug): ContentTypePage
    {
        foreach (config()->array('urls.content_types') as $column => $class) {
            if ($slug->getAttribute((string) $column) !== null) {
                $page = app((string) $class);
                abort_unless($page instanceof ContentTypePage, 404);

                return $page;
            }
        }

        abort(404);
    }

    private function follow(?ResolvedRedirect $redirect, Request $request): ?RedirectResponse
    {
        if (! $redirect instanceof ResolvedRedirect) {
            return null;
        }

        abort_if($redirect->isGone() || $redirect->targetPath === null, Response::HTTP_GONE);

        // One primary-key update, and only for a path that has a redirect row: a redirect hit is rare and the write stays synchronous so the counter is exact (ADR 0028).
        $redirect->record?->recordHit();

        // Not url(): the URL generator trims the trailing slash these targets must keep.
        return new RedirectResponse($request->getSchemeAndHttpHost().$redirect->targetPath, $redirect->status);
    }
}
