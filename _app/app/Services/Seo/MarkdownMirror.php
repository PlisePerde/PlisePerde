<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Cache\FailSoftCache;
use App\Services\Cache\PublicContentStamp;
use App\Services\Content\FaqItems;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Legal\LegalPages;
use App\Services\Localization\ShopClock;
use App\Services\Pricing\PriceDisplay;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\Freshness\ContentFingerprint;
use App\Services\Seo\Freshness\ContentFreshnessTracker;
use App\Services\Seo\Mirror\CategoryMirror;
use App\Services\Seo\Mirror\MirrorRenderer;
use App\Services\Seo\Mirror\ProductMirror;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Markdown mirror of a published page (docs/07-seo-geo/ai-llm.md AI-01…AI-10): generated on request from Blade templates,
 * cached per content version and region, never written to disk. It carries only what the public page shows to a signed-out
 * visitor: no stock count, cost, group price, personal data or link to a page that is not public or is `noindex` (AI-08). Types:
 * product, category, CMS page, blog post, legal document and the home page (`/index.md`, Q-73). A `noindex` page has no mirror
 * and the editor can switch one page's mirror off in the SEO panel (AI-04).
 *
 * @phpstan-type Mirror array{body: string, canonical: string, modified: CarbonInterface}
 */
final readonly class MarkdownMirror
{
    /** The home page's mirror path is `/index.md` and `/{locale}/index.md`; no content can take this name (Q-73). */
    public const string HOME_SLUG = 'index';

    public function __construct(
        private SeoSettings $seo,
        private GeneralSettings $general,
        private ContentUrl $urls,
        private SeoMetaResolver $resolver,
        private ContentAlternates $alternates,
        private LegalPages $legal,
        private ProductMirror $products,
        private CategoryMirror $categories,
        private MirrorRenderer $renderer,
        private RelatedLinks $related,
        private ContentFingerprint $fingerprints,
        private ContentFreshnessTracker $freshness,
        private SitemapPageEntries $fixedPages,
        private PublicContentStamp $stamp,
        private FaqItems $faqs,
    ) {}

    /**
     * @return Mirror|null null when there is no public mirror (AI-04)
     */
    public function for(string $slug, string $locale): ?array
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return null;
        }

        if ($slug === self::HOME_SLUG) {
            return $this->homeVisible($locale) ? $this->home($locale) : null;
        }

        $legalCode = $this->legalCode($slug, $locale);

        if ($legalCode !== null) {
            return $this->legalDocument($legalCode, $slug, $locale);
        }

        $model = $this->content($slug, $locale);

        if (! $model instanceof Model || ! $this->visible($model, $locale)) {
            return null;
        }

        $canonical = $this->urls->absolute($slug, $locale);
        $type = match (true) {
            $model instanceof Product => 'product',
            $model instanceof Category => 'category',
            $model instanceof Page => 'page',
            default => 'post',
        };
        $body = $this->cached($type, (int) $model->getKey(), $locale, fn (): string => match (true) {
            $model instanceof Product => $this->products->render($model, $locale, $canonical),
            $model instanceof Category => $this->categories->render($model, $locale, $canonical, fn (string $target, bool $mirrored): string => $mirrored ? $this->url($target, $locale) : $this->urls->absolute($target, $locale)),
            default => $this->article($model, $locale, $canonical),
        }, $model instanceof Product ? $this->products->questionContext($model->id) : '');
        $updated = $model->getAttribute('updated_at');
        $modified = $this->freshness->observe($type, (string) $model->getKey(), $locale, $this->fingerprints->of($model, $locale), $updated instanceof CarbonInterface ? $updated : null);

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    /**
     * Whether `for()` would answer, without building the body or its date: the HTML page only needs this to print its
     * `rel="alternate"` link.
     */
    public function has(string $slug, string $locale): bool
    {
        if (! $this->seo->markdown_mirrors_enabled) {
            return false;
        }

        if ($slug === self::HOME_SLUG) {
            return $this->homeVisible($locale);
        }

        $legalCode = $this->legalCode($slug, $locale);

        if ($legalCode !== null) {
            return $this->resolver->isIndexableLocale($locale) && $this->legal->find($legalCode, $locale) !== null;
        }

        $model = $this->content($slug, $locale);

        return $model instanceof Model && $this->visible($model, $locale);
    }

    /**
     * The same answer for content the page controller already holds.
     */
    public function offers(Model $model, string $locale): bool
    {
        return $this->seo->markdown_mirrors_enabled && $this->visible($model, $locale);
    }

    public function url(string $slug, string $locale): string
    {
        return rtrim($this->urls->absolute($slug, $locale), '/').'.md';
    }

    private function content(string $slug, string $locale): ?Model
    {
        $entry = Slug::query()->where('locale', $locale)->where('slug', $slug)->first();

        return match (true) {
            ! $entry instanceof Slug => null,
            $entry->product_id !== null => Product::query()->find($entry->product_id),
            $entry->category_id !== null => Category::query()->find($entry->category_id),
            $entry->page_id !== null => Page::query()->find($entry->page_id),
            $entry->post_id !== null => Post::query()->find($entry->post_id),
            default => null,
        };
    }

    private function homeVisible(string $locale): bool
    {
        $target = SeoTarget::route(SeoTarget::ROUTE_HOME);

        return $this->resolver->allowsIndexing($target, $locale) && $this->resolver->row($target, $locale)?->markdown_mirror_enabled !== false;
    }

    /**
     * Published, indexable in this language and not switched off in the SEO panel (AI-04, AI-08).
     */
    private function visible(Model $model, string $locale): bool
    {
        return $this->alternates->ready($model, $locale) && $this->resolver->row(SeoTarget::of($model), $locale)?->markdown_mirror_enabled !== false;
    }

    /**
     * A CMS page or a blog post with its text from the block document.
     */
    private function article(Model $model, string $locale, string $canonical): string
    {
        assert($model instanceof Page || $model instanceof Post);

        return $this->renderer->inLocale($locale, function () use ($model, $locale, $canonical): string {
            $translation = $model->translation($locale);
            $summary = $translation?->getAttribute($model instanceof Page ? 'summary' : 'excerpt');
            $blocks = (array) ($translation?->getAttribute('content_blocks')['blocks'] ?? []);
            $facts = [];

            if ($model instanceof Post) {
                $clock = app(ShopClock::class);
                $facts = array_filter([
                    (string) __('mirror_content.author') => (string) $model->author?->name,
                    (string) __('mirror_content.published') => $model->published_at === null ? '' : $clock->displayDate($model->published_at),
                    (string) __('mirror.updated') => $model->content_updated_at === null ? '' : $clock->displayDate($model->content_updated_at),
                ], static fn (string $value): bool => $value !== '');
            }

            return $this->renderer->render('article', $locale, [
                'title' => (string) $translation?->getAttribute('title'),
                'summary' => is_string($summary) && $summary !== '' ? trim((string) preg_replace('/\s+/u', ' ', $summary)) : null,
                'canonical' => $canonical,
                'facts' => $facts,
                'body' => BlocksMarkdown::render(array_values(array_filter($blocks, static fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) !== 'faq'))),
                'faq' => array_map(static fn (array $item): array => ['question' => $item['question'], 'answer' => RichText::plain($item['answer'])], [...PageBlocks::faqItems(['blocks' => $blocks]), ...$this->resolver->faqOf($this->resolver->row(SeoTarget::of($model), $locale)), ...($model instanceof Page ? $this->faqs->forPage($model->kind, $locale) : [])]),
                'related' => $model instanceof Post ? array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $this->url($link['slug'], $locale)], $this->related->categories($locale)) : [],
            ]);
        });
    }

    /**
     * A legal document from its published version, with the version number and the date it took effect.
     *
     * @return Mirror|null
     */
    private function legalDocument(string $code, string $slug, string $locale): ?array
    {
        $page = $this->resolver->isIndexableLocale($locale) ? $this->legal->find($code, $locale) : null;

        if ($page === null) {
            return null;
        }

        $canonical = $this->urls->absolute($slug, $locale);
        $body = $this->cached('legal-'.$code, $page['version_no'], $locale, fn (): string => $this->renderer->inLocale($locale, fn (): string => $this->renderer->render('article', $locale, [
            'title' => (string) __('store.legal.documents.'.$code),
            'summary' => null,
            'canonical' => $canonical,
            'facts' => array_filter([
                (string) __('mirror.version') => (string) $page['version_no'],
                (string) __('mirror.effective_at') => $page['effective_at'] === null ? '' : app(ShopClock::class)->displayDate(Carbon::parse($page['effective_at'], 'UTC')),
            ], static fn (string $value): bool => $value !== ''),
            'body' => RichText::plain($page['body'], true),
            'faq' => [],
            'related' => [],
        ])));
        $modified = $this->freshness->observe('legal', $code, $locale, $this->fingerprints->hash([$page['version_no'], $page['body']]), $page['effective_at'] === null ? null : Carbon::parse($page['effective_at'], 'UTC'));

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $modified];
    }

    private function legalCode(string $slug, string $locale): ?string
    {
        /** @var array<string, array<string, string>> $pages */
        $pages = config('legal.pages');

        foreach ($pages as $code => $slugs) {
            if (($slugs[$locale] ?? null) === $slug) {
                return $code;
            }
        }

        return null;
    }

    /**
     * @return Mirror
     */
    private function home(string $locale): array
    {
        $canonical = $this->urls->absolute('', $locale);
        $body = $this->cached('home', 0, $locale, fn (): string => $this->renderer->render('home', $locale, [
            'brand' => $this->general->brand_name,
            'slogan' => trim((string) ($this->general->brand_slogan[$locale] ?? '')) ?: null,
            'canonical' => $canonical,
            'categories' => array_map(fn (array $link): array => ['name' => $link['name'], 'url' => $this->url($link['slug'], $locale)], $this->related->categories($locale)),
        ]));

        return ['body' => $body, 'canonical' => $canonical, 'modified' => $this->fixedPages->homeModified($locale)];
    }

    /**
     * Kept per content version (any change of content, price, stock, rate or setting bumps it, AI-06) and per region, because the
     * shown price depends on the visitor's zone, currency and VAT display (AC-SEO-PRICE-01). The brand and address are part of
     * the key as they appear in every mirror.
     *
     * @param  \Closure(): string  $build
     * @param  string  $content  a digest of text the content stamp does not follow
     */
    private function cached(string $type, int $id, string $locale, \Closure $build, string $content = ''): string
    {
        $key = implode(':', ['md', $type, $id, $locale, hash('xxh3', $this->stamp->value().'|'.$this->general->brand_name.$this->general->site_url.$this->priceContext($type).$content)]);

        return (string) app(FailSoftCache::class)->remember($key, config()->integer('seo.documents.ttl_seconds'), $build);
    }

    private function priceContext(string $type): string
    {
        if (! in_array($type, ['product', 'category'], true)) {
            return '';
        }

        $display = app(PriceDisplay::class);
        $zone = $display->zone();

        return $zone === null ? '' : $zone->code_key.'|'.$display->currencyCode($zone).'|'.($display->includesTax($zone) ? 'gross' : 'net');
    }
}
