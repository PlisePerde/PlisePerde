<?php

declare(strict_types=1);

namespace App\Services\Errors;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

/**
 * A missing address in another language whose content exists in the default language gets a link to it (error-empty-states.md
 * §6, "not available in this language"). It must never fail an error page, so any problem means no link.
 */
final readonly class DefaultLanguageLink
{
    public function __construct(private Locales $locales, private ContentUrl $urls, private ContentAlternates $alternates) {}

    public function for(Request $request, string $locale): ?string
    {
        try {
            $default = $this->locales->default()->code;
            $segments = explode('/', trim($request->path(), '/'));

            if ($locale === $default || count($segments) !== 2 || $segments[0] !== $locale) {
                return null;
            }

            $entry = Slug::query()->whereIn('locale', [$locale, $default])->where('slug', $segments[1])->orderByRaw('locale = ? desc', [$locale])->first();
            $model = $entry instanceof Slug ? $this->model($entry) : null;

            if (! $model instanceof Model || ! $this->alternates->ready($model, $default)) {
                return null;
            }

            $column = $this->column($entry);
            $slug = $column === null ? null : Slug::query()->where('locale', $default)->where($column, $model->getKey())->value('slug');

            return is_string($slug) ? $this->urls->path($slug, $default) : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function column(Slug $entry): ?string
    {
        return match (true) {
            $entry->product_id !== null => 'product_id',
            $entry->category_id !== null => 'category_id',
            $entry->page_id !== null => 'page_id',
            $entry->post_id !== null => 'post_id',
            default => null,
        };
    }

    private function model(Slug $entry): ?Model
    {
        return match (true) {
            $entry->product_id !== null => Product::query()->find($entry->product_id),
            $entry->category_id !== null => Category::query()->find($entry->category_id),
            $entry->page_id !== null => Page::query()->find($entry->page_id),
            $entry->post_id !== null => Post::query()->find($entry->post_id),
            default => null,
        };
    }
}
