<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Services\Catalog\Listing\ListingParams;
use App\Services\Content\PublishedPosts;
use Illuminate\Support\Facades\Lang;

/**
 * The query of the blog index in another language: search and page under that language's names. A page number past the end of that language's list becomes its last page, so the link never ends in a 404.
 */
final readonly class BlogLanguageQuery
{
    public function __construct(private ListingParams $params, private PublishedPosts $posts) {}

    /**
     * @param  array<array-key, mixed>  $query
     * @return array<array-key, mixed>
     */
    public function translate(array $query, string $source, string $target): array
    {
        $page = $this->params->name('page', $source);
        $search = $this->line('blog.search_parameter', $source);
        $translated = array_diff_key($query, array_flip([$page, $this->line('blog.topic_parameter', $source), $search]));

        if (is_string($query[$search] ?? null)) {
            $translated[$this->line('blog.search_parameter', $target)] = $query[$search];
        }

        $number = is_string($query[$page] ?? null) && ctype_digit($query[$page]) ? (int) $query[$page] : 1;
        $number = $number > 1 ? min($number, (int) ceil($this->posts->listedCount($target) / config()->integer('blog.per_page'))) : 1;

        if ($number > 1) {
            $translated[$this->params->name('page', $target)] = (string) $number;
        }

        return $translated;
    }

    private function line(string $key, string $locale): string
    {
        return (string) Lang::get($key, [], $locale);
    }
}
