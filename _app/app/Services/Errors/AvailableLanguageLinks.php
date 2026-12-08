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
 * A missing content address answers 404 and lists every other active language the same content can be opened in (URL-55,
 * translation.md "Çevirisiz içerik"). It must never fail an error page, so any problem means an empty list.
 */
final readonly class AvailableLanguageLinks
{
    public function __construct(private Locales $locales, private ContentUrl $urls, private ContentAlternates $alternates) {}

    /**
     * @return list<array{name: string, tag: string, url: string}>
     */
    public function for(Request $request, string $locale): array
    {
        try {
            // An address longer than any real one is never looked up (the same limit as the redirect resolver): the 404 page answers without reading the address tables.
            if (strlen($request->path()) > config()->integer('urls.max_path_length')) {
                return [];
            }

            $default = $this->locales->default()->code;
            $segments = explode('/', trim($request->path(), '/'));
            $expected = $locale === $default ? 1 : 2;

            if (count($segments) !== $expected || ($locale !== $default && $segments[0] !== $locale)) {
                return [];
            }

            $entry = Slug::query()->where('slug', end($segments))->orderByRaw('locale = ? desc', [$locale])->first();
            $column = $entry instanceof Slug ? $this->column($entry) : null;
            $model = $column === null ? null : $this->model($entry, $column);

            if (! $model instanceof Model) {
                return [];
            }

            $slugs = Slug::query()->where($column, $model->getKey())->pluck('slug', 'locale');
            $links = [];

            foreach ($this->locales->active() as $candidate) {
                $slug = $slugs->get($candidate->code);

                if ($candidate->code !== $locale && is_string($slug) && $this->alternates->readable($model, $candidate->code)) {
                    $links[] = ['name' => $candidate->name, 'tag' => $candidate->language_tag, 'url' => $this->urls->path($slug, $candidate->code)];
                }
            }

            return $links;
        } catch (Throwable) {
            return [];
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

    private function model(Slug $entry, string $column): ?Model
    {
        return match ($column) {
            'product_id' => Product::query()->find($entry->product_id),
            'category_id' => Category::query()->find($entry->category_id),
            'page_id' => Page::query()->find($entry->page_id),
            default => Post::query()->find($entry->post_id),
        };
    }
}
