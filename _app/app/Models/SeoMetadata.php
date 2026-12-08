<?php

declare(strict_types=1);

namespace App\Models;

use App\Events\Seo\SeoMetadataChanged;
use App\Observers\PageCacheObserver;
use App\Services\Seo\SeoMetaResolver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * The SEO fields of one content item (or fixed route) in one language (docs/04-database/schema/content.md, SCN-03).
 * An empty field means "inherit" (title template, page text, settings default).
 *
 * @property int $id
 * @property int|null $product_id
 * @property int|null $category_id
 * @property int|null $page_id
 * @property int|null $post_id
 * @property string|null $route_key
 * @property string $locale
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $canonical_override
 * @property string|null $og_title
 * @property string|null $og_description
 * @property int|null $og_media_id
 * @property string|null $twitter_card
 * @property string|null $twitter_title
 * @property string|null $twitter_description
 * @property int|null $twitter_media_id
 * @property list<array{question: string, answer: string}>|null $faq
 * @property bool $robots_index
 * @property bool $robots_follow
 * @property bool $robots_nosnippet
 * @property int|null $robots_max_snippet
 * @property bool $robots_noarchive
 * @property bool $include_in_sitemap
 * @property bool $markdown_mirror_enabled
 * @property bool $include_in_llms_txt
 * @property string|null $focus_keyword
 * @property array<string, mixed>|null $schema_override
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['product_id', 'category_id', 'page_id', 'post_id', 'route_key', 'locale', 'meta_title', 'meta_description', 'canonical_override', 'og_title', 'og_description', 'og_media_id', 'twitter_card', 'twitter_title', 'twitter_description', 'twitter_media_id', 'faq', 'robots_index', 'robots_follow', 'robots_nosnippet', 'robots_max_snippet', 'robots_noarchive', 'include_in_sitemap', 'markdown_mirror_enabled', 'include_in_llms_txt', 'focus_keyword', 'schema_override'])]
final class SeoMetadata extends Model
{
    #[\Override]
    protected $table = 'seo_metadata';

    protected static function booted(): void
    {
        $changed = static function (self $row): void {
            app(SeoMetaResolver::class)->flush();

            // One domain event for every SEO change, so caches, sitemaps, mirrors and IndexNow never keep old data (SEO-41).
            if ($row->wasRecentlyCreated || $row->wasChanged() || ! $row->exists) {
                SeoMetadataChanged::dispatch($row);
            }
        };
        self::saved($changed);
        self::deleted($changed);
    }

    /**
     * Each question reads as "question, answer" in this order on every engine: a MySQL JSON column returns the keys in its own order.
     *
     * @return Attribute<array<mixed>|null, never>
     */
    protected function faq(): Attribute
    {
        return Attribute::get(static function (mixed $value): ?array {
            $items = is_string($value) ? json_decode($value, true) : $value;

            return is_array($items)
                ? array_map(static fn (mixed $item): mixed => is_array($item) ? array_replace(array_intersect_key(['question' => null, 'answer' => null], $item), $item) : $item, $items)
                : null;
        });
    }

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean', 'robots_follow' => 'boolean', 'robots_nosnippet' => 'boolean', 'robots_noarchive' => 'boolean',
            'include_in_sitemap' => 'boolean', 'markdown_mirror_enabled' => 'boolean', 'include_in_llms_txt' => 'boolean',
            'schema_override' => 'array', 'faq' => 'array',
        ];
    }
}
