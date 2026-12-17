<?php

declare(strict_types=1);

namespace App\Services\Faq;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\DB;

/**
 * The pages whose FAQ list a moderator may copy an answered question into (spec 097): the home page and every published page,
 * blog post, category and product, named in the question's language. A choice is the SEO target key (`SeoTarget::key()`).
 */
final readonly class FaqTargets
{
    /** `seo_metadata` column => [the table and its translations, the name column, the label group]. */
    private const array SOURCES = [
        'page_id' => ['pages', 'page_translations', 'title', 'page'],
        'post_id' => ['posts', 'post_translations', 'title', 'post'],
        'category_id' => ['categories', 'category_translations', 'name', 'category'],
        'product_id' => ['products', 'product_translations', 'name', 'product'],
    ];

    /**
     * @return array<string, array<string, string>> group label => [target key => name]
     */
    public function options(string $locale): array
    {
        $options = [(string) __('faq_questions.targets.home') => [SeoTarget::route(SeoTarget::ROUTE_HOME)->key() => (string) __('faq_questions.targets.home')]];

        foreach (self::SOURCES as $column => [$table, $translations, $name, $group]) {
            $rows = DB::table($table.' as o')->join($translations.' as t', static fn ($join) => $join->on('t.'.$column, '=', 'o.id')->where('t.locale', $locale))
                ->where('o.status', PublicationStatus::Published->value)
                ->when($column === 'page_id', static fn ($query) => $query->whereNotIn('o.kind', ['legal', 'home']))
                ->orderBy('t.'.$name)->get(['o.id', 't.'.$name.' as name']);

            foreach ($rows as $row) {
                $options[(string) __('faq_questions.targets.'.$group)][$column.':'.$row->id] = (string) $row->name;
            }
        }

        return $options;
    }

    /**
     * The target a choice names, or null when it is not one of the offered kinds.
     */
    public function resolve(string $key): ?SeoTarget
    {
        if ($key === SeoTarget::route(SeoTarget::ROUTE_HOME)->key()) {
            return SeoTarget::route(SeoTarget::ROUTE_HOME);
        }

        [$column, $id] = array_pad(explode(':', $key, 2), 2, '');

        if (! isset(self::SOURCES[$column]) || ! ctype_digit($id)) {
            return null;
        }

        $model = match ($column) {
            'page_id' => Page::query()->find((int) $id),
            'post_id' => Post::query()->find((int) $id),
            'category_id' => Category::query()->find((int) $id),
            default => Product::query()->find((int) $id),
        };

        return $model === null ? null : SeoTarget::of($model);
    }
}
