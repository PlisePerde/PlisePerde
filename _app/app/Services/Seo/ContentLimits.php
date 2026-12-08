<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Product;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;

/**
 * The two content limits of the SEO settings and what they do at run time (docs/07-seo-geo/seo.md §3.3): `seo.min_content_words`
 * (a page with less text is thin) and `seo.html_budget_kilobytes` (a page type's HTML must stay under its budget). Both only inform
 * staff, in the SEO report and in the SEO panel of the editors; neither closes a page to search engines (documented decision).
 * The budget applies to whole pages and is proven by `HtmlBudgetTest`; staff are warned when the text an editor wrote alone
 * already fills the budget, because the page can then never stay under it.
 */
final readonly class ContentLimits
{
    public const string THIN = 'thin_text';

    public const string OVER_BUDGET = 'over_html_budget';

    /** @var array<class-string<Model>, list<string>> the rich text columns of a translation that end up in the page's HTML */
    private const array HTML_FIELDS = [
        Product::class => ['short_description', 'description', 'safety_warning', 'limitations'],
        Category::class => ['description', 'lower_text'],
    ];

    public function __construct(private SeoSettings $seo) {}

    public static function wordCount(string $text): int
    {
        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /**
     * The smallest word count of a page type; 0 when the type has no floor.
     *
     * @param  string  $pageType  `product`, `category` or `blog-post` (also `blog`)
     */
    public function floor(string $pageType): int
    {
        return (int) ($this->seo->min_content_words[$pageType === 'blog-post' ? 'blog' : $pageType] ?? 0);
    }

    /**
     * The HTML budget of a page type in bytes; 0 when the type has none.
     */
    public function budgetBytes(string $pageType): int
    {
        return (int) ($this->seo->html_budget_kilobytes[$pageType] ?? 0) * 1024;
    }

    /**
     * Bytes of the rich text a product or a category holds in a language; other content has no budget and reads 0.
     */
    public function htmlBytes(Model $model, string $locale): int
    {
        if (! $model instanceof Product && ! $model instanceof Category) {
            return 0;
        }

        $bytes = 0;

        foreach (self::HTML_FIELDS[$model::class] as $field) {
            $value = $model->translation($locale)?->getAttribute($field);
            $bytes += is_string($value) ? strlen($value) : 0;
        }

        return $bytes;
    }

    /**
     * @param  string  $body  the plain text of the page (`SeoContentText`)
     * @return list<string> `thin_text` and `over_html_budget`, whichever apply
     */
    public function problems(string $pageType, string $body, int $htmlBytes): array
    {
        $floor = $this->floor($pageType);
        $budget = $this->budgetBytes($pageType);

        return array_values(array_filter([
            $floor > 0 && self::wordCount($body) < $floor ? self::THIN : null,
            $budget > 0 && $htmlBytes > $budget ? self::OVER_BUDGET : null,
        ]));
    }
}
