<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Data\Seo\SeoMeta;
use App\Data\Seo\ShareImage;
use App\Models\SeoMetadata;
use App\Services\Content\LiveFacts;
use App\Services\Localization\ShopClock;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Database\Eloquent\Model;

/**
 * The one place that decides the title, description, robots, canonical override and share values of a page (SEO-01, SEO-02):
 * the editor's `seo_metadata` row wins, an empty field falls back to the page's own text, then to the title template and the
 * settings default. A caller may only tighten robots (`noindex, follow` for a wizard address); the final value is composed here,
 * where a language that is not indexable (`seo.indexable_locales`) is always `noindex` (SEO-19).
 */
#[Singleton]
final class SeoMetaResolver
{
    public const int DESCRIPTION_LIMIT = 155;

    /** A cut description is not made shorter than this many characters, however wide its letters print. */
    private const int DESCRIPTION_SHORTEST_CUT = 70;

    /** Characters taken off per try while a cut description is still too wide. */
    private const int DESCRIPTION_STEP = 5;

    private const string INDEX_PREVIEW = 'max-image-preview:large';

    private const string TEMPLATE_SEPARATORS = " \t—–|-·:";

    /** The year variable of a title, a description or a title template (ADR-0840). */
    public const string YEAR = '{year}';

    /** @var array<string, SeoMetadata|null> */
    private array $rows = [];

    /**
     * The settings are read from the container on every use: this object lives as long as the process, and a settings change
     * (a brand move, a newly indexable language) must reach titles and robots at once, also in a long-running worker.
     */
    private function seo(): SeoSettings
    {
        return app(SeoSettings::class);
    }

    private function general(): GeneralSettings
    {
        return app(GeneralSettings::class);
    }

    /**
     * @param  string|array<int, string|null>|null  $fallbackDescription  the page's own texts in the order they are tried (SEO-11)
     * @param  string  $baseRobots  what the caller already knows (for example `noindex, follow` for a wizard address); a noindex here always wins
     * @param  int  $page  the page of a paged listing; from the second on the title carries the page number (SEO-05)
     */
    public function resolve(?SeoTarget $target, string $locale, string $pageType, string $fallbackTitle, string|array|null $fallbackDescription = null, string $baseRobots = 'index, follow', int $page = 1): SeoMeta
    {
        $row = $target instanceof SeoTarget ? $this->row($target, $locale) : null;
        ['title' => $title, 'description' => $description] = $this->text($row?->meta_title, $row?->meta_description, $fallbackTitle, $fallbackDescription, $pageType, $locale, $page);
        $images = app(ShareImageResolver::class);
        $image = $images->resolve($row?->og_media_id, $target, $locale, $fallbackTitle);
        $twitterImage = $images->chosen($row?->twitter_media_id);

        return new SeoMeta(
            title: $title,
            description: $description,
            robots: $this->composeRobots($baseRobots, $locale, $row),
            canonicalOverride: $this->canonicalOverride($row, $locale, $target),
            ogTitle: $this->dated($this->notCut($row?->og_title), $locale) ?? $title,
            ogDescription: $this->dated($this->notCut($row?->og_description), $locale) ?? $description,
            ogImage: $image,
            twitterCard: $this->filled($row?->twitter_card) ?? 'summary_large_image',
            twitterTitle: $this->dated($this->filled($row?->twitter_title), $locale),
            twitterDescription: $this->dated($this->filled($row?->twitter_description), $locale),
            twitterImage: $twitterImage === null ? null : new ShareImage($twitterImage->getFullUrl(), $fallbackTitle),
            includeInSitemap: $row->include_in_sitemap ?? true,
            markdownMirrorEnabled: $row->markdown_mirror_enabled ?? true,
            includeInLlmsTxt: $row->include_in_llms_txt ?? true,
            focusKeyword: $this->filled($row?->focus_keyword),
            schemaOverride: $row?->schema_override,
            faq: $this->faqOf($row),
        );
    }

    /**
     * The title and description a page ends up with for the given editor input; the SERP preview and `resolve()` share it.
     *
     * @param  string|array<int, string|null>|null  $fallbackDescription
     * @return array{title: string, description: string|null}
     */
    public function text(?string $metaTitle, ?string $metaDescription, string $fallbackTitle, string|array|null $fallbackDescription, string $pageType, string $locale, int $page = 1): array
    {
        $own = $this->dated($this->filled($metaTitle), $locale);
        $title = match (true) {
            $own !== null => $page > 1 ? $own.TitleSeparator::GLUE.__('seo.page_label', [], $locale).' '.$page : $own,
            $page > 1 => $this->fill($this->pagedTemplate($locale), $fallbackTitle, $locale, $page),
            default => $this->templated($fallbackTitle, $pageType, $locale),
        };

        return [
            'title' => $this->withoutRepeatedBrand($title, $locale),
            'description' => $this->dated($this->notCut($metaDescription), $locale) ?? $this->summarise($fallbackDescription) ?? $this->defaultDescription($locale, $fallbackTitle),
        ];
    }

    /**
     * A title template filled for one page, for a screen that shows a template before it is saved.
     */
    public function filledTemplate(string $template, string $title, string $locale): string
    {
        return $this->fill($template, $title, $locale, 1);
    }

    /**
     * The description a page falls back to when it has neither its own nor one from its content: the shop-wide text of the settings, else
     * (when the page's title is known) the title with the brand and its slogan, so no indexable page is left without a snippet (SEO-11).
     */
    public function defaultDescription(string $locale, ?string $title = null): ?string
    {
        $configured = $this->filled($this->seo()->default_meta_description[$locale] ?? null);
        $title = $this->filled($title);

        if ($configured !== null || $title === null) {
            return $configured;
        }

        $brand = trim($this->general()->brand_name);
        $slogan = trim((string) ($this->general()->brand_slogan[$locale] ?? '')) ?: (string) __('seo.default_description_tail', [], $locale);
        $head = FoldedText::of($title, $locale) === FoldedText::of($brand, $locale) || $brand === '' ? $title : $title.' — '.$brand;

        return $this->fitDescription($head.'. '.$slogan);
    }

    /**
     * The title of a page that has no SEO row (cart, search, …): the same template, so every title looks alike.
     */
    public function plainTitle(string $title, string $pageType, string $locale): string
    {
        return $this->templated($title, $pageType, $locale);
    }

    /**
     * The template the page would use, as the editor sees it in the SERP preview.
     */
    public function template(string $pageType, string $locale): string
    {
        return $this->typedTemplate($pageType, $locale)
            ?? $this->configTemplate($pageType)
            ?? ($this->seo()->title_template[$locale] ?? '{title} | {brand}');
    }

    /**
     * Where the title of a page comes from, for the label beside the panel field (§2.2): the editor's own text or the template.
     */
    public function hasOwnTitle(?string $metaTitle): bool
    {
        return $this->filled($metaTitle) !== null;
    }

    /**
     * The robots value of a page: `noindex` when the caller, the editor or the language says so, and the large image preview on
     * every indexable page (SEO-19, SEO-20).
     */
    public function composeRobots(string $base, string $locale, ?SeoMetadata $row = null): string
    {
        $noindex = str_contains($base, 'noindex') || ($row instanceof SeoMetadata && ! $row->robots_index) || ! $this->isIndexableLocale($locale);
        $follow = str_contains($base, 'nofollow') || ($row instanceof SeoMetadata && ! $row->robots_follow) ? 'nofollow' : 'follow';
        $parts = [$noindex ? 'noindex' : 'index', $follow];

        if ($row?->robots_nosnippet) {
            $parts[] = 'nosnippet';
        } elseif ($row?->robots_max_snippet !== null) {
            $parts[] = 'max-snippet:'.$row->robots_max_snippet;
        }

        if (! $noindex) {
            $parts[] = self::INDEX_PREVIEW;
        }

        if ($row?->robots_noarchive) {
            $parts[] = 'noarchive';
        }

        return implode(', ', $parts);
    }

    public function isIndexableLocale(string $locale): bool
    {
        return in_array($locale, $this->seo()->indexable_locales, true);
    }

    /**
     * The one "may this address be indexed" answer for the editor's side (SEO-01, SEO-23): the language is indexable and the
     * editor did not set the page to `noindex`. Sitemap, hreflang, llms.txt, mirrors and the Merchant feed all ask here.
     */
    public function allowsIndexing(SeoTarget $target, string $locale): bool
    {
        return $this->isIndexableLocale($locale) && $this->row($target, $locale)?->robots_index !== false;
    }

    /**
     * The editor's canonical override when it is still a valid target (SEO-18), null when the page is its own canonical.
     */
    public function canonicalOf(SeoTarget $target, string $locale): ?string
    {
        return $this->canonicalOverride($this->row($target, $locale), $locale, $target);
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    public function faqOf(?SeoMetadata $row): array
    {
        // `SeoMetadataStore` stores complete pairs only; a hand-edited row is still filtered before it reaches a page.
        return array_values(array_filter((array) $row?->getAttribute('faq'), static fn (mixed $item): bool => is_array($item) && is_string($item['question'] ?? null) && is_string($item['answer'] ?? null)));
    }

    public function flush(): void
    {
        $this->rows = [];
    }

    /**
     * Reads the rows of a whole list of products with one query, so asking for each of them costs none.
     *
     * @param  list<int>  $productIds
     */
    public function primeProducts(array $productIds): void
    {
        $targets = array_filter(array_map(SeoTarget::product(...), $productIds), fn (SeoTarget $target): bool => ! array_key_exists($target->key().'@'.$this->seo()->indexable_locales[0], $this->rows));

        if ($targets === []) {
            return;
        }

        $found = SeoMetadata::query()->whereIn('product_id', array_map(static fn (SeoTarget $target): mixed => $target->value, $targets))->get()->groupBy('product_id');

        foreach ($targets as $target) {
            $own = $found->get($target->value)?->keyBy('locale');

            foreach ($this->seo()->indexable_locales as $code) {
                $this->rows[$target->key().'@'.$code] = $own?->get($code);
            }
        }
    }

    public function row(SeoTarget $target, string $locale): ?SeoMetadata
    {
        $key = $target->key().'@'.$locale;

        if (! array_key_exists($key, $this->rows)) {
            // The page asks for its own row and then for one per other language (hreflang), so all of them are read together.
            $found = SeoMetadata::query()->where($target->column, $target->value)->get()->keyBy('locale');

            foreach ([$locale, ...$this->seo()->indexable_locales] as $code) {
                $this->rows[$target->key().'@'.$code] = $found->get($code);
            }
        }

        return $this->rows[$key];
    }

    /**
     * Reads the SEO rows of many models of one kind in one query, so a sitemap or an index page does not ask once per model and language.
     *
     * @param  iterable<Model>  $models
     */
    public function prime(iterable $models): void
    {
        $byColumn = [];

        foreach ($models as $model) {
            $target = SeoTarget::of($model);

            // A model whose languages are all loaded already is not asked for again.
            if (array_any($this->seo()->indexable_locales, fn (string $locale): bool => ! array_key_exists($target->key().'@'.$locale, $this->rows))) {
                $byColumn[$target->column][] = $target->value;
            }
        }

        foreach ($byColumn as $column => $values) {
            $found = SeoMetadata::query()->whereIn($column, $values)->get()->keyBy(fn (SeoMetadata $row): string => $column.':'.$row->getAttribute($column).'@'.$row->locale);

            foreach ($values as $value) {
                foreach ($this->seo()->indexable_locales as $locale) {
                    $key = $column.':'.$value.'@'.$locale;
                    $this->rows[$key] = $found->get($key);
                }
            }
        }
    }

    private function canonicalOverride(?SeoMetadata $row, string $locale, ?SeoTarget $target): ?string
    {
        $override = $this->filled($row?->canonical_override);

        return $override !== null && app(CanonicalTargets::class)->isValid($override, $locale, $target) ? $override : null;
    }

    private function templated(string $title, string $pageType, string $locale): string
    {
        $brand = $this->general()->brand_name;

        // The home page's title is the brand itself: its own template adds the slogan instead of the brand a second time.
        if ($pageType === 'home') {
            return $this->fill($this->template($pageType, $locale), $title, $locale, 1);
        }

        // A title that already carries the brand is never suffixed with it twice.
        if ($brand !== '' && str_contains(FoldedText::of($title, $locale), FoldedText::of($brand, $locale))) {
            return $title;
        }

        return $this->fill($this->template($pageType, $locale), $title, $locale, 1);
    }

    /**
     * "Brand | Brand" (a page named like the shop, wrapped by the brand template) reads as the brand once; every other title is kept as it is.
     */
    private function withoutRepeatedBrand(string $title, string $locale): string
    {
        $brand = trim($this->general()->brand_name);

        if ($brand === '' || preg_match('/^(.+?)\s*[|\x{2013}\x{2014}\x{00BB}-]\s*(.+)$/u', $title, $parts) !== 1) {
            return $title;
        }

        $folded = FoldedText::of($brand, $locale);

        return FoldedText::of(trim($parts[1]), $locale) === $folded && FoldedText::of(trim($parts[2]), $locale) === $folded ? trim($parts[1]) : $title;
    }

    /**
     * The live tokens of a title or description an editor wrote (LiveFacts): `{year}` is the shop's calendar year when the page is
     * built, so "Plise Perde Fiyatları {year}" reads 2026 now and 2027 from the first of January without anyone editing it, and a
     * price token quotes the price list (ADR-0840).
     */
    private function dated(?string $text, string $locale): ?string
    {
        return $text === null || ! str_contains($text, '{') ? $text : app(LiveFacts::class)->fill($text, $locale);
    }

    private function year(): string
    {
        return app(ShopClock::class)->now()->format('Y');
    }

    private function fill(string $template, string $title, string $locale, int $page): string
    {
        $filled = strtr($template, [
            '{title}' => $title,
            '{brand}' => $this->general()->brand_name,
            '{slogan}' => trim((string) ($this->general()->brand_slogan[$locale] ?? '')),
            '{page_label}' => (string) __('seo.page_label', [], $locale),
            '{n}' => (string) $page,
            self::YEAR => $this->year(),
        ]);

        // A variable without a value must not leave its separator behind ("Brand — ").
        return trim((string) preg_replace('/\s+/u', ' ', $filled), self::TEMPLATE_SEPARATORS);
    }

    private function typedTemplate(string $pageType, string $locale): ?string
    {
        $typed = $this->seo()->page_type_title_templates[$pageType] ?? null;
        $typed = is_array($typed) ? ($typed[$locale] ?? null) : $typed;

        return is_string($typed) && $typed !== '' ? $typed : null;
    }

    private function pagedTemplate(string $locale): string
    {
        return $this->typedTemplate('paged', $locale) ?? $this->configTemplate('paged') ?? '{title} | {page_label} {n} | {brand}';
    }

    private function configTemplate(string $pageType): ?string
    {
        $template = config('seo.title_templates.'.$pageType);

        return is_string($template) ? $template : null;
    }

    /**
     * The first meaningful paragraph of the first text that has one, without markup, cut on a word boundary to at most
     * `DESCRIPTION_LIMIT` characters including the ellipsis (SEO-11).
     *
     * @param  string|array<int, string|null>|null  $texts
     */
    private function summarise(string|array|null $texts): ?string
    {
        foreach ((array) $texts as $text) {
            $paragraphs = preg_split('#(?:</(?:p|div|li|h[1-6])\s*>|<br\s*/?>|\R\s*\R)#iu', (string) $text) ?: [];

            foreach ($paragraphs as $paragraph) {
                $plain = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($paragraph), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

                if ($plain !== '') {
                    return $this->fitDescription($plain);
                }
            }
        }

        return null;
    }

    /**
     * A generated description that fits the result both in characters (SEO-11) and in pixels (SEO-11a). Whole sentences come first,
     * so the snippet ends on a full stop, while they reach the rule's least length (SEO-10); otherwise the text is cut on a word
     * boundary with an ellipsis, shorter until it prints inside the result.
     */
    private function fitDescription(string $plain): string
    {
        $width = app(SerpTitleWidth::class);
        $fits = static fn (string $text): bool => mb_strlen($text) <= self::DESCRIPTION_LIMIT && $width->descriptionFits($text);

        if ($fits($plain)) {
            return $plain;
        }

        $kept = '';

        foreach (preg_split('/(?<=[.!?])\s+/u', $plain) ?: [] as $sentence) {
            $longer = trim($kept.' '.$sentence);

            if (! $fits($longer)) {
                break;
            }

            $kept = $longer;
        }

        if (mb_strlen($kept) >= FocusKeywordAnalyzer::DESCRIPTION_MIN) {
            return $kept;
        }

        $limit = self::DESCRIPTION_LIMIT;

        do {
            $cut = WordLimit::of($plain, $limit);
            $limit -= self::DESCRIPTION_STEP;
        } while (! $width->descriptionFits($cut) && $limit > self::DESCRIPTION_SHORTEST_CUT);

        return $cut;
    }

    /**
     * A stored text that ends in an ellipsis was cut by a machine (often in the middle of a word: "Plise Per…"): it is not shown as it
     * is; the page falls back to its title or content summary, which are cut on a word boundary (TD-165).
     */
    private function notCut(mixed $value): ?string
    {
        $text = $this->filled($value);

        return $text !== null && str_ends_with($text, '…') ? null : $text;
    }

    private function filled(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
