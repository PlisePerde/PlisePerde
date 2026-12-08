<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Media as LibraryMedia;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Services\Legal\LegalTranslationGaps;
use App\Services\Localization\Locales;
use App\Services\Media\MediaForLocale;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The bulk SEO report (`seo-report`, docs/07-seo-geo/seo.md §3.3): problems of published products, categories, pages and posts
 * per active language, and legal documents without a published version in a language. Read only; it never changes content. The eleven lists of the document plus two data checks (no address,
 * nothing to show as a description) and the categories without any published product (thin content, CRW-07).
 */
final readonly class SeoAudit
{
    /** @var list<string> the eleven documented lists in their order, then the two data checks and the thin category list (CRW-07) */
    public const array PROBLEMS = [
        'noindex', 'auto_description', 'duplicate_title', 'duplicate_description', 'missing_og_image', 'missing_image_alt',
        'canonical_override', 'missing_translation', 'noindex_language', 'orphan', 'old_brand_title', 'missing_slug', 'missing_description', 'thin_content', 'invalid_canonical', 'broken_link',
        'missing_product_image', ContentLimits::THIN, ContentLimits::OVER_BUDGET,
    ];

    /** @var array<string, list<string>> severity => problems; whatever is not named is a warning (CA-01) */
    private const array SEVERITIES = [
        'error' => ['missing_slug', 'missing_description', 'duplicate_title', 'invalid_canonical', 'broken_link', 'missing_product_image'],
        'info' => ['noindex', 'canonical_override'],
    ];

    public static function severityOf(string $problem): string
    {
        return array_find_key(self::SEVERITIES, static fn (array $problems): bool => in_array($problem, $problems, true)) ?? 'warning';
    }

    /**
     * @return list<string> the problems, the blocking ones first
     */
    public static function bySeverity(): array
    {
        $rank = ['error' => 0, 'warning' => 1, 'info' => 2];
        $problems = self::PROBLEMS;
        usort($problems, static fn (string $one, string $other): int => $rank[self::severityOf($one)] <=> $rank[self::severityOf($other)]);

        return $problems;
    }

    public function __construct(private Locales $locales, private SeoSettings $seo, private SeoContentText $texts, private InboundLinks $inbound, private LegalTranslationGaps $legalGaps, private MediaForLocale $localized, private SeoMetaResolver $resolver, private BrokenContentLinks $brokenLinks, private ContentLimits $limits) {}

    /**
     * @param  string|null  $onlyLocale  limits the report to one language (the report's language filter)
     * @return list<array{problem: string, locale: string, type: string, id: int, name: string}>
     */
    public function findings(?string $onlyLocale = null): array
    {
        $rows = SeoMetadata::query()->get()->keyBy(static fn (SeoMetadata $row): string => self::rowKey($row));
        $findings = [];
        $titles = [];
        $descriptions = [];
        // Everything the per-item checks need is read up front: the number of queries does not grow with the catalogue.
        $items = $this->items();
        $models = array_column($items, 1);
        $slugs = $this->slugs();
        $broken = $this->brokenLinks->holders();

        foreach ($this->locales->active() as $locale) {
            if ($onlyLocale !== null && $onlyLocale !== $locale->code) {
                continue;
            }

            $inbound = $this->inbound->countsFor($models, $locale->code);

            foreach ($items as [$type, $model]) {
                $translated = $this->translated($model, $locale->code);
                $label = $this->label($model, $locale->code);

                if (! $translated) {
                    $findings[] = $this->finding('missing_translation', $locale->code, $type, $model, $label);

                    continue;
                }

                $key = $this->itemKey($model, $locale->code);
                $row = $rows->get($key);
                $text = $this->texts->withSlug($model, $locale->code, $slugs[$key] ?? null);
                // The title a searcher sees: the editor's own text as is, otherwise the name inside its page type's title template (SEO-02).
                $title = $this->resolver->text($row?->meta_title, null, $label, null, $type === 'post' ? 'blog-post' : $type, $locale->code)['title'];
                $description = $this->filled($row?->meta_description) ?? $this->filled($text['description']);

                foreach ([...$this->problemsOf($model, $locale->code, $row, $text['slug'], $description, $inbound[SeoTarget::of($model)->key()]), ...$this->limits->problems($type === 'post' ? 'blog-post' : $type, $text['body'], $this->limits->htmlBytes($model, $locale->code))] as $problem) {
                    $findings[] = $this->finding($problem, $locale->code, $type, $model, $label);
                }

                if (isset($broken[$type.':'.$model->getKey().'@'.$locale->code])) {
                    $findings[] = $this->finding('broken_link', $locale->code, $type, $model, $label);
                }

                $titles[$locale->code][FoldedText::of($title, $locale->code)][] = [$type, $model, $label];

                if ($description !== null) {
                    $descriptions[$locale->code][FoldedText::of($description, $locale->code)][] = [$type, $model, $label];
                }
            }
        }

        return [...$findings, ...$this->legalGaps->findings($onlyLocale), ...$this->duplicates('duplicate_title', $titles), ...$this->duplicates('duplicate_description', $descriptions)];
    }

    /**
     * @return list<string>
     */
    private function problemsOf(Model $model, string $locale, ?SeoMetadata $row, ?string $slug, ?string $description, int $inboundLinks): array
    {
        $problems = [];
        $add = static function (bool $condition, string $problem) use (&$problems): void {
            if ($condition) {
                $problems[] = $problem;
            }
        };

        $add($model instanceof Product && $this->texts->images($model, $locale)->isEmpty(), 'missing_product_image');
        $add($model instanceof Category && ! $model->products->contains(static fn (Product $product): bool => $product->status === PublicationStatus::Published), 'thin_content');
        $add($slug === null, 'missing_slug');
        $add($description === null, 'missing_description');
        $add($row?->robots_index === false, 'noindex');
        $add($this->filled($row?->meta_description) === null, 'auto_description');
        $add($row?->og_media_id === null && $this->filled($this->seo->default_og_image) === null, 'missing_og_image');
        $add(($model instanceof Product && $this->texts->images($model, $locale)->count() > count($this->texts->alts($model, $locale))) || (($model instanceof Category || $model instanceof Post) && $this->coverWithoutAlt($model, $locale)), 'missing_image_alt');
        $add($this->filled($row?->canonical_override) !== null, 'canonical_override');
        // The target stopped being a valid, indexable page: the page is its own canonical again and the editor is told (SEO-18).
        $add($this->filled($row?->canonical_override) !== null && $this->resolver->canonicalOf(SeoTarget::of($model), $locale) === null, 'invalid_canonical');
        $add(! in_array($locale, $this->seo->indexable_locales, true), 'noindex_language');
        $add($inboundLinks === 0, 'orphan');
        $add($this->oldBrandIn($row?->meta_title), 'old_brand_title');

        return $problems;
    }

    private function coverWithoutAlt(Category|Post $content, string $locale): bool
    {
        return $this->localized->ordered($content->getMedia('cover'), $locale)->contains(static fn (Media $media): bool => ! $media instanceof LibraryMedia || $media->localizedText('alt', $locale) === null);
    }

    /**
     * Published content of every type that has a public page.
     *
     * @return list<array{string, Model}>
     */
    private function items(): array
    {
        $items = [];

        foreach (Product::query()->with(['translations', 'media', 'categories'])->where('status', PublicationStatus::Published)->orderBy('id')->get() as $product) {
            $items[] = ['product', $product];
        }

        foreach (Category::query()->with(['translations', 'media', 'products'])->where('status', PublicationStatus::Published)->orderBy('id')->get() as $category) {
            $items[] = ['category', $category];
        }

        foreach (Page::query()->with('translations')->where('status', 'published')->where('kind', '<>', 'legal')->orderBy('id')->get() as $page) {
            $items[] = ['page', $page];
        }

        // Key guides first, so every list names the most important pages at the top (§3.1 cornerstone).
        foreach (Post::query()->with(['translations', 'media'])->where('status', 'published')->orderByDesc('is_cornerstone')->orderBy('id')->get() as $post) {
            $items[] = ['post', $post];
        }

        return $items;
    }

    /**
     * Every content address, read once.
     *
     * @return array<string, string> `column:id@locale` => slug
     */
    private function slugs(): array
    {
        $slugs = [];

        foreach (Slug::query()->whereNull('route_key')->get() as $slug) {
            $slugs[self::rowKey($slug)] = (string) $slug->getAttribute('slug');
        }

        return $slugs;
    }

    private function translated(Model $model, string $locale): bool
    {
        return match (true) {
            $model instanceof Page, $model instanceof Post => (bool) ($model->translation($locale)->is_ready ?? false),
            $model instanceof Product, $model instanceof Category => $model->hasTranslation($locale),
            default => false,
        };
    }

    private function label(Model $model, string $locale): string
    {
        $name = match (true) {
            $model instanceof Page, $model instanceof Post => $model->translation($locale)?->getAttribute('title'),
            $model instanceof Product, $model instanceof Category => $model->translated('name', $locale),
            default => null,
        };

        return is_string($name) && $name !== '' ? $name : '#'.$model->getKey();
    }

    private function oldBrandIn(?string $title): bool
    {
        return $title !== null && array_any($this->seo->previous_brand_names, static fn (mixed $brand): bool => is_string($brand) && $brand !== '' && str_contains(FoldedText::of($title, 'en'), FoldedText::of($brand, 'en')));
    }

    /**
     * @param  array<string, array<string, list<array{string, Model, string}>>>  $buckets  locale => folded text => items
     * @return list<array{problem: string, locale: string, type: string, id: int, name: string}>
     */
    private function duplicates(string $problem, array $buckets): array
    {
        $findings = [];

        foreach ($buckets as $locale => $byText) {
            foreach ($byText as $same) {
                if (count($same) > 1) {
                    foreach ($same as [$type, $model, $label]) {
                        $findings[] = $this->finding($problem, (string) $locale, $type, $model, $label);
                    }
                }
            }
        }

        return $findings;
    }

    private function itemKey(Model $model, string $locale): string
    {
        $target = SeoTarget::of($model);

        return $target->column.':'.$target->value.'@'.$locale;
    }

    private static function rowKey(Model $row): string
    {
        foreach (['product_id', 'category_id', 'page_id', 'post_id'] as $column) {
            if ($row->getAttribute($column) !== null) {
                return $column.':'.$row->getAttribute($column).'@'.$row->getAttribute('locale');
            }
        }

        return 'route_key:'.$row->getAttribute('route_key').'@'.$row->getAttribute('locale');
    }

    private function filled(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @return array{problem: string, locale: string, type: string, id: int, name: string}
     */
    private function finding(string $problem, string $locale, string $type, Model $model, string $name): array
    {
        $id = $model->getKey();
        if (! is_int($id)) {
            throw new \InvalidArgumentException('A model without an integer key cannot be audited: '.$model::class);
        }

        return ['problem' => $problem, 'locale' => $locale, 'type' => $type, 'id' => $id, 'name' => $name];
    }
}
