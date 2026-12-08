<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * The per-language sitemap trees (ADR-0780): /sitemap.xml and /sitemap-{type}.xml for the default language, /{locale}/sitemap.xml and
 * /{locale}/sitemap-{type}.xml for the others, served from the server cache (SR-01). When building fails the last good copy
 * is served, and without one the answer is 503 with `Retry-After` (never an empty or broken 200).
 */
final readonly class SitemapController
{
    private const string TYPE = 'application/xml; charset=UTF-8';

    public function __construct(private SitemapBuilder $sitemaps, private DocumentCache $cache) {}

    public function index(Request $request): Response
    {
        $locale = (string) $request->route('locale');

        abort_unless($this->sitemaps->hasLanguage($locale), 404);

        return DocumentResponse::make($this->cache->remember('sitemap-index:'.$locale, fn (): array => $this->sitemaps->index($locale)), self::TYPE);
    }

    /**
     * The language's XSL stylesheet that shows every sitemap file as the same table in a browser (ADR-0783); no part of the sitemap itself.
     */
    public function stylesheet(Request $request): Response
    {
        $locale = (string) $request->route('locale');
        abort_unless($this->sitemaps->hasLanguage($locale), 404);

        $labels = (array) trans('layout.sitemap.xml', [], $locale);

        return new Response('<?xml version="1.0" encoding="UTF-8"?>'."\n".view('seo.sitemap-xsl', ['locale' => $locale, 'labels' => $labels])->render(), 200, ['Content-Type' => 'text/xsl; charset=UTF-8', 'X-Robots-Tag' => 'noindex', 'Cache-Control' => 'public, max-age=3600']);
    }

    /**
     * The route defaults carry the language, so every parameter is read by name (a controller call passes them by position).
     */
    public function show(Request $request): Response
    {
        $locale = (string) $request->route('locale');
        $type = (string) $request->route('type');
        $page = $request->route('page');
        $number = $page === null ? 1 : (int) $page;
        $name = 'sitemap:'.$locale.':'.$type.':'.$number;

        try {
            $known = $this->sitemaps->isKnown($locale, $type, $number);
        } catch (Throwable $exception) {
            report($exception);

            return DocumentResponse::make($this->cache->lastGood($name), self::TYPE);
        }

        abort_unless($known, 404);

        return DocumentResponse::make($this->cache->remember($name, fn (): array => $this->sitemaps->urlset($locale, $type, $number)), self::TYPE);
    }
}
