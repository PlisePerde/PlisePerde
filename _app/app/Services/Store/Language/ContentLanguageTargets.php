<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Catalog\Listing\ListingTranslatedAddresses;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\ValueObjects\ShownContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The versions of a product, category, page or post visitors can read, whether or not search engines are offered them: an
 * equivalent exists as soon as the content is published and translated. Works for the "not in this language" 404 too, which
 * is asked for under a slug of another language (URL-55).
 */
final readonly class ContentLanguageTargets
{
    private const string PATH_PATTERN = '#^/(?:[a-z]{2}/)?([a-z0-9]+(?:-[a-z0-9]+)*)/$#';

    private const array TARGETS = ['product_id' => Product::class, 'category_id' => Category::class, 'page_id' => Page::class, 'post_id' => Post::class];

    public function __construct(
        private Locales $locales,
        private ContentUrl $urls,
        private ContentAlternates $alternates,
        private ListingParams $listingParams,
        private ListingTranslatedAddresses $listing,
        private ProductQueryNames $productNames,
    ) {}

    /**
     * @return array<string, string> language code => site-relative address
     */
    public function for(Request $request, string $current): array
    {
        $content = $this->content($request, $current);
        $shown = $request->attributes->get(ShownContent::REQUEST_ATTRIBUTE);

        return $content instanceof Model ? $this->of($content, $current, LanguageAddress::query($request), $shown instanceof ShownContent ? $shown->slugs : null) : [];
    }

    /**
     * @param  array<array-key, mixed>  $query  the query of the page in the current language
     * @param  Collection<string, string>|null  $slugs  the content's slugs by language when the caller already has them
     * @return array<string, string> language code => site-relative address
     */
    public function of(Model $content, string $current, array $query, ?Collection $slugs = null): array
    {
        $column = array_search($content::class, self::TARGETS, true);

        if ($column === false) {
            return [];
        }

        $slugs ??= Slug::query()->where($column, $content->getKey())->pluck('slug', 'locale');
        $targets = [];

        foreach ($this->locales->active() as $locale) {
            $slug = $slugs->get($locale->code);

            if (is_string($slug) && $this->alternates->readable($content, $locale->code)) {
                $targets[$locale->code] = LanguageAddress::build($this->urls->path($slug, $locale->code), $locale->code === $current ? $query : $this->translated($content, $query, $current, $locale->code));
            }
        }

        return $targets;
    }

    /**
     * The content a request asks for, null when its address names none.
     */
    public function content(Request $request, string $current): ?Model
    {
        $shown = $request->attributes->get(ShownContent::REQUEST_ATTRIBUTE);

        if ($shown instanceof ShownContent) {
            return $shown->content;
        }

        if (strlen($request->getPathInfo()) > config()->integer('urls.max_path_length') || preg_match(self::PATH_PATTERN, $request->getPathInfo(), $match) !== 1) {
            return null;
        }

        $entry = Slug::query()->where('slug', $match[1])->orderByRaw('locale = ? desc', [$current])->orderBy('id')->first();

        if (! $entry instanceof Slug) {
            return null;
        }

        foreach (self::TARGETS as $column => $class) {
            $id = $entry->getAttribute($column);

            if ($id !== null) {
                return $class::query()->with('translations')->whereKey($id)->first();
            }
        }

        return null;
    }

    /**
     * @param  array<array-key, mixed>  $query
     * @return array<array-key, mixed>
     */
    private function translated(Model $content, array $query, string $source, string $target): array
    {
        if ($content instanceof Product) {
            return LanguageAddress::rename($query, $this->productNames->between($source, $target));
        }

        if (! $content instanceof Category) {
            return $query;
        }

        $state = $this->listingParams->state($this->listingParams->rawFromQuery($query, $source), $source);
        $listingNames = array_map(fn (string $key): string => $this->listingParams->name($key, $source), array_keys(ListingParams::KEYS));

        return $this->listing->query($content, $state, $source, $target) + array_diff_key($query, array_flip($listingNames));
    }
}
