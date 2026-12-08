<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Data\Seo\CachedDocument;
use App\Http\Controllers\Seo\LlmsFullTxtController;
use App\Http\Controllers\Seo\LlmsTxtController;
use App\Services\Localization\Locales;
use App\Services\Seo\Llms\LlmsFullDocument;
use App\Services\Seo\Llms\LlmsLocales;
use App\Services\Seo\Llms\LlmsTxtDocument;
use App\Settings\SeoSettings;
use Carbon\CarbonInterface;

/**
 * Rebuilds the technical files of the current content version that are not cached yet (the sitemaps and the llms files of every
 * language), so the first crawler never waits for them. Reading every sitemap address also finds changed content: its `lastmod` moves and IndexNow hears about it (SR-07, SR-21).
 */
final readonly class SeoDocumentWarmer
{
    public function __construct(private DocumentCache $cache, private SitemapBuilder $sitemaps, private LlmsTxtDocument $llms, private LlmsFullDocument $llmsFull, private SeoSettings $seo, private Locales $locales, private SeoMetaResolver $resolver) {}

    /**
     * @return int how many documents were built
     */
    public function warm(): int
    {
        $built = 0;

        foreach ($this->sitemaps->languages() as $locale) {
            $built += $this->build('sitemap-index:'.$locale, fn (): array => $this->sitemaps->index($locale));
        }

        foreach ($this->sitemaps->files() as ['locale' => $locale, 'type' => $type, 'page' => $page]) {
            $built += $this->build('sitemap:'.$locale.':'.$type.':'.$page, fn (): array => $this->sitemaps->urlset($locale, $type, $page));
        }

        if ($this->seo->llms_txt_enabled) {
            foreach (LlmsLocales::ordered($this->locales, $this->resolver) as $locale) {
                $built += $this->build(LlmsTxtController::DOCUMENT.':'.$locale->code, fn (): array => ['body' => $this->llms->render($locale->code), 'modified' => null]);
                $built += $this->build(LlmsFullTxtController::DOCUMENT.':'.$locale->code, fn (): array => ['body' => $this->llmsFull->render($locale->code), 'modified' => null]);
            }
        }

        return $built;
    }

    /**
     * @param  \Closure(): array{body: string, modified: CarbonInterface|null}  $build
     */
    private function build(string $name, \Closure $build): int
    {
        if ($this->cache->current($name) instanceof CachedDocument) {
            return 0;
        }

        $this->cache->rebuild($name, $build);

        return 1;
    }
}
