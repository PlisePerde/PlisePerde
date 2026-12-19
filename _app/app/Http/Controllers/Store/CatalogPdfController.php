<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\CatalogPage;
use App\Models\Slug;
use App\Services\Content\CatalogBook;
use App\Services\Content\CatalogPages;
use App\Services\Documents\Catalog\CatalogPdf;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\RedirectResolver;
use App\ValueObjects\ResolvedRedirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /{slug}.pdf and /{locale}/{slug}.pdf (spec 112): the printed catalogue of a published catalogue page, 404 for every other address. The
 * answer names the page as its canonical, so the file never competes with it in a search result.
 */
final readonly class CatalogPdfController
{
    public function __invoke(Request $request, CatalogPages $catalogs, CatalogPdf $pdf, Locales $locales, ContentUrl $urls, RedirectResolver $redirects): Response|RedirectResponse
    {
        $slug = (string) $request->route('slug');
        $locale = $request->route('locale');
        $current = app()->getLocale();

        // The default language has no prefix, like the page itself.
        abort_if(is_string($locale) && ($locale !== $current || $locale === $locales->default()->code), 404);

        $pageId = Slug::query()->where('locale', $current)->where('slug', $slug)->value('page_id');
        $catalog = $pageId === null ? null : $catalogs->published($current)->firstWhere('page_id', $pageId);
        $bytes = $catalog instanceof CatalogPage ? $pdf->bytes($catalog, $current) : null;

        if ($bytes === null) {
            return $this->moved($request, $redirects->resolve($urls->path($slug, $current)), $catalogs, $current);
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$slug.CatalogBook::PDF_EXTENSION.'"',
            'Link' => '<'.$urls->absolute($slug, $current).'>; rel="canonical"',
        ]);
    }

    /**
     * A catalogue whose address changed keeps its file reachable: the old `.pdf` goes to the new page's `.pdf`.
     */
    private function moved(Request $request, ?ResolvedRedirect $moved, CatalogPages $catalogs, string $locale): RedirectResponse
    {
        $target = $moved?->targetPath;
        abort_if($target === null || ! in_array($target, array_column($catalogs->cards($locale), 'path'), true), 404);

        return new RedirectResponse($request->getSchemeAndHttpHost().rtrim($target, '/').CatalogBook::PDF_EXTENSION, 301);
    }
}
