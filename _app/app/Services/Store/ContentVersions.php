<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Exceptions\Store\TranslationUnavailableException;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use Illuminate\Database\Eloquent\Model;

/**
 * The languages a piece of content can be read in, for the address that asked for a language it does not have (URL-55).
 */
final readonly class ContentVersions
{
    private const array TARGETS = ['product_id' => Product::class, 'category_id' => Category::class, 'page_id' => Page::class, 'post_id' => Post::class];

    public function __construct(private Locales $locales, private ContentUrl $urls, private ContentAlternates $alternates) {}

    /**
     * @return list<array{name: string, tag: string, url: string}> published versions other than the requested language
     */
    public function of(Model $content, string $requested): array
    {
        $column = array_search($content::class, self::TARGETS, true);

        if ($column === false) {
            return [];
        }

        $slugs = Slug::query()->where($column, $content->getKey())->pluck('slug', 'locale');
        $versions = [];

        foreach ($this->locales->active() as $locale) {
            $slug = $slugs->get($locale->code);

            if ($locale->code !== $requested && is_string($slug) && $this->alternates->readable($content, $locale->code)) {
                $versions[] = ['name' => $locale->name, 'tag' => $locale->language_tag, 'url' => $this->urls->path($slug, $locale->code)];
            }
        }

        return $versions;
    }

    /**
     * Ends the request when the content is published in another language but not in the requested one.
     *
     * @throws TranslationUnavailableException
     */
    public function refuse(Model $content, string $requested): void
    {
        if ($this->alternates->readable($content, $requested)) {
            return;
        }

        $versions = $this->of($content, $requested);

        if ($versions !== []) {
            throw new TranslationUnavailableException($versions);
        }
    }

    /**
     * The same for an address that only another language knows: its content has no address in the requested one.
     *
     * @throws TranslationUnavailableException
     */
    public function refuseForeignSlug(string $slug, string $requested): void
    {
        $foreign = Slug::query()->where('slug', $slug)->where('locale', '<>', $requested)->orderBy('id')->first();

        if (! $foreign instanceof Slug) {
            return;
        }

        foreach (self::TARGETS as $column => $class) {
            $id = $foreign->getAttribute($column);

            if ($id !== null && ($content = $class::query()->with('translations')->whereKey($id)->first()) !== null) {
                $this->refuse($content, $requested);
            }
        }
    }
}
