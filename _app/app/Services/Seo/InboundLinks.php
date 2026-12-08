<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentLinkScanner;
use App\Services\Routing\InternalLinkCheck;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * How many public pages of the shop link to a content item (focus keyword check 9 and the orphan list of the SEO report):
 * the menus, the category listings, the home page's category list and the blog index, and the links written inside the
 * texts (page and post blocks, product and category descriptions) of other content.
 */
final readonly class InboundLinks
{
    private const string CONTENT_PATTERN = '#^/(?:([a-z]{2})/)?([a-z0-9]+(?:-[a-z0-9]+)*)/$#';

    public function __construct(private ContentLinkScanner $scanner, private InternalLinkCheck $links, private Locales $locales) {}

    public function count(Model $model, string $locale): int
    {
        return $this->countsFor([$model], $locale)[SeoTarget::of($model)->key()];
    }

    /**
     * The count of one item in every language, reading the texts of the shop once instead of once per language.
     *
     * @param  array<array-key, string>  $locales
     * @return array<string, int> locale => number of links
     */
    public function countInLocales(Model $model, array $locales): array
    {
        $scan = $this->scanTexts();
        $counts = [];

        foreach ($locales as $locale) {
            $counts[$locale] = $this->countsFor([$model], $locale, $scan)[SeoTarget::of($model)->key()];
        }

        return $counts;
    }

    /**
     * The counts of many items with a fixed number of queries (one per menu target kind, one for the categories of the
     * products, one for the parents), so the SEO report does not query once per item.
     *
     * @param  list<Model>  $models
     * @param  array<string, array<string, array<string, true>>>|null  $scan  the result of `scanTexts()` when the caller already has it
     * @return array<string, int> `SeoTarget::key()` => number of links
     */
    public function countsFor(array $models, string $locale, ?array $scan = null): array
    {
        $targets = array_map(static fn (Model $model): array => [$model, SeoTarget::of($model)], $models);
        $ids = [];

        foreach ($targets as [, $target]) {
            $ids[$target->column][] = $target->value;
        }

        $menu = $this->fromMenus($ids, $locale);
        $texts = $this->fromTexts($locale, $scan ?? $this->scanTexts());
        new EloquentCollection(array_values(array_filter($models, static fn (Model $model): bool => $model instanceof Product)))->loadMissing('categories');
        $parents = $this->publishedCategoryIds(array_filter(array_map(static fn (Model $model): ?int => $model instanceof Category ? $model->parent_id : null, $models)));
        $counts = [];

        foreach ($targets as [$model, $target]) {
            $counts[$target->key()] = ($menu[$target->key()] ?? 0) + ($texts[$target->key()] ?? 0) + $this->structural($model, $parents);
        }

        return $counts;
    }

    /**
     * @param  array<string, list<int|string>>  $ids  menu target column => ids
     * @return array<string, int> `column:id` => menu items of the language that point at it
     */
    private function fromMenus(array $ids, string $locale): array
    {
        $counts = [];

        foreach ($ids as $column => $values) {
            $rows = DB::table('menu_items as i')->join('menus as m', 'm.id', '=', 'i.menu_id')->where('m.locale', $locale)->whereIn('i.'.$column, array_values(array_unique($values)))
                ->select('i.'.$column.' as target_id')->selectRaw('count(*) as links')->groupBy('i.'.$column)->get();

            foreach ($rows as $row) {
                $counts[$column.':'.$row->target_id] = (int) $row->links;
            }
        }

        return $counts;
    }

    /**
     * The links of every text, grouped by the language and the slug they point at.
     *
     * @return array<string, array<string, array<string, true>>> locale => slug => holders (`type:id`) that link to it
     */
    private function scanTexts(): array
    {
        $default = $this->locales->default()->code;
        $found = [];

        foreach ($this->scanner->links() as $link) {
            $path = $this->links->pathOf($link['link']);

            if ($path !== null && preg_match(self::CONTENT_PATTERN, $path, $match) === 1) {
                $found[$match[1] === '' ? $default : $match[1]][$match[2]][$link['type'].':'.$link['id']] = true;
            }
        }

        return $found;
    }

    /**
     * Texts of other content that link to an address in the language, each text counted once per target.
     *
     * @param  array<string, array<string, array<string, true>>>  $scan
     * @return array<string, int> `column:id` => number of other texts that link to it
     */
    private function fromTexts(string $locale, array $scan): array
    {
        $bySlug = $scan[$locale] ?? [];

        if ($bySlug === []) {
            return [];
        }

        $counts = [];

        foreach (Slug::query()->where('locale', $locale)->whereIn('slug', array_map(strval(...), array_keys($bySlug)))->get() as $row) {
            foreach (['product_id' => 'product', 'category_id' => 'category', 'page_id' => 'page', 'post_id' => 'post'] as $column => $type) {
                $id = $row->getAttribute($column);

                if ($id !== null) {
                    $counts[$column.':'.$id] = count(array_diff_key($bySlug[$row->slug], [$type.':'.$id => true]));
                }
            }
        }

        return $counts;
    }

    /**
     * @param  array<array-key, int>  $ids
     * @return array<int, true>
     */
    private function publishedCategoryIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $published = [];

        foreach (Category::query()->whereKey(array_values(array_unique($ids)))->where('status', PublicationStatus::Published)->pluck('id') as $id) {
            $published[(int) $id] = true;
        }

        return $published;
    }

    /**
     * @param  array<int, true>  $publishedParents
     */
    private function structural(Model $model, array $publishedParents): int
    {
        return match (true) {
            // Every published category lists its products; the home page lists the root categories.
            $model instanceof Product => $model->categories->filter(static fn (Category $category): bool => $category->status === PublicationStatus::Published)->count(),
            $model instanceof Category => $model->parent_id === null ? 1 : (isset($publishedParents[$model->parent_id]) ? 1 : 0),
            // The blog index lists every published post.
            $model instanceof Post => $model->status === PublicationStatus::Published ? 1 : 0,
            default => 0,
        };
    }
}
